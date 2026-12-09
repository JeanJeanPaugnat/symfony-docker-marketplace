<?php

namespace App\Service;

use Peast\Peast;
use Peast\Syntax\Exception as PeastSyntaxException;
use Peast\Syntax\Node\Node;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Vérifie qu'un fichier envoyé est bien un sketch p5.js et refuse les API
 * dont un filtre graphique n'a pas besoin.
 *
 * C'est une liste noire : elle relève la barre mais ne remplace pas un vrai
 * bac à sable. La vraie protection reste que le site n'exécute jamais ces
 * scripts (ils sont seulement proposés au téléchargement).
 */
final class P5FilterValidator
{
    private const MAX_FILTER_SIZE = 500 * 1024;

    private const SUSPICIOUS = [
        'eval', 'Function',                             // exécuter du code dynamique
        'fetch', 'XMLHttpRequest', 'WebSocket',         // réseau (exfiltration de données)
        'EventSource', 'sendBeacon',
        'cookie', 'localStorage', 'sessionStorage', 'indexedDB', // données de l'utilisateur
        'importScripts', 'Worker',                      // charger d'autres scripts
        'httpGet', 'httpPost', 'httpDo',                // réseau via les helpers de p5.js
        'location', 'opener',                           // redirection / accès à la page parente
    ];

    // Objets globaux du navigateur par lesquels on peut atteindre n'importe quelle API
    private const GLOBAL_OBJECTS = ['window', 'document', 'globalThis', 'self', 'navigator', 'top', 'parent', 'frames'];

    // Fonctions qui exécutent du code quand on leur passe une chaîne : setTimeout('alert(1)')
    private const STRING_EVALUATORS = ['setTimeout', 'setInterval'];

    public function validate(UploadedFile $file): void
    {
        // verifie la taille du fichier envoyé
        if($file->getSize() > self::MAX_FILTER_SIZE) {
            throw new BadRequestHttpException('Le fichier du filtre est trop volumineux. Taille maximale autorisée : 500 Ko.');
        }

        // verifie le vrai type mime du fichier envoyé.
        // libmagic devine souvent mal le JS (une "class" est vue comme du C++ : text/x-c++),
        // donc on accepte tout type texte : le contenu est de toute façon analysé plus bas.
        $mime = (string) $file->getMimeType();
        $allowedMimes = ['application/javascript', 'application/x-javascript'];
        if (!str_starts_with($mime, 'text/') && !in_array($mime, $allowedMimes, true)) {
            throw new BadRequestHttpException('Le fichier ne semble pas être du JavaScript.');
        }

        // verifie le texte du fichier si ça ressemble à un P5.js
        $content = file_get_contents($file->getPathname());
        if ($content === false || trim($content) === '') {
            throw new BadRequestHttpException('Le fichier du filtre est vide.');
        }
        
        // Un fichier texte ne contient jamais d'octet nul : c'est la signature d'un binaire
        if (str_contains($content, "\0")) {
            throw new BadRequestHttpException('Le fichier contient des données binaires.');
        }

        // Le texte doit être de l'UTF-8 valide
        if (!mb_check_encoding($content, 'UTF-8')) {
            throw new BadRequestHttpException('Le fichier doit être encodé en UTF-8.');
        }

        // On retire le BOM UTF-8 éventuel (ajouté par certains éditeurs Windows)
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // vérifie que c'est du JS syntaxiquement valide
        // On transforme le code en arbre (AST) sans jamais l'exécuter.
        try {
            $ast = Peast::latest($content)->parse();
        } catch (PeastSyntaxException $e) {
            throw new BadRequestHttpException(sprintf(
                'Erreur de syntaxe JS ligne %d : %s',
                $e->getPosition()->getLine(),
                $e->getMessage()
            ));
        }

        // vérifie que c'est bien un sketch p5 (setup() ou draw())
        $this->assertIsP5Sketch($ast);

        // refuse les filtres qui utilisent des APIs qu'un filtre graphique n'a pas à utiliser
        $suspicious = $this->findSuspiciousCode($ast);
        if ($suspicious !== []) {
            throw new BadRequestHttpException('Le filtre utilise du code non autorisé : ' . implode(', ', $suspicious) . '.');
        }
    }

    /**
     * Cherche une fonction setup() ou draw(), quelle que soit la façon de l'écrire.
     */
    private function assertIsP5Sketch(Node $ast): void
    {
        $foundFunctions = [];

        $ast->traverse(function (Node $node) use (&$foundFunctions) {
            switch ($node->getType()) {
                // function setup() { ... }
                case 'FunctionDeclaration':
                    if ($node->getId() !== null) {
                        $foundFunctions[] = $node->getId()->getName();
                    }
                    break;

                // const setup = () => { ... }   ou   let draw = function () { ... }
                case 'VariableDeclarator':
                    if ($node->getId()->getType() === 'Identifier') {
                        $foundFunctions[] = $node->getId()->getName();
                    }
                    break;

                // setup = () => {}   ou mode instance p5 : p.setup = () => {}
                case 'AssignmentExpression':
                    $left = $node->getLeft();
                    if ($left->getType() === 'Identifier') {
                        $foundFunctions[] = $left->getName();
                    } elseif ($left->getType() === 'MemberExpression'
                        && !$left->getComputed()
                        && $left->getProperty()->getType() === 'Identifier') {
                        $foundFunctions[] = $left->getProperty()->getName();
                    }
                    break;
            }
        });

        if (!array_intersect(['setup', 'draw'], $foundFunctions)) {
            throw new BadRequestHttpException('Un filtre p5.js doit définir une fonction setup() ou draw().');
        }
    }


    private function findSuspiciousCode(Node $ast): array
    {
        $warnings = [];

        $ast->traverse(function (Node $node) use (&$warnings) {
            $line = $node->getLocation()->getStart()->getLine();

            switch ($node->getType()) {
                // fetch(...), eval(...), et aussi les propriétés : document.cookie, navigator.sendBeacon
                case 'Identifier':
                    if (in_array($node->getName(), self::SUSPICIOUS, true)) {
                        $warnings[] = sprintf('%s (ligne %d)', $node->getName(), $line);
                    }
                    break;

                // Chaînes qui contiennent un nom suspect : window['fetch'], new Function('...')
                case 'Literal':
                    if (is_string($node->getValue()) && in_array($node->getValue(), self::SUSPICIOUS, true)) {
                        $warnings[] = sprintf('chaîne "%s" (ligne %d)', $node->getValue(), $line);
                    }
                    break;

                // import('https://...') : charge du code externe
                case 'ImportExpression':
                    $warnings[] = sprintf('import() dynamique (ligne %d)', $line);
                    break;

                case 'MemberExpression':
                    $object = $node->getObject();
                    $property = $node->getProperty();

                    // window['fe' + 'tch'] : accès calculé sur un objet global = tentative de contournement
                    if ($node->getComputed()
                        && $object->getType() === 'Identifier'
                        && in_array($object->getName(), self::GLOBAL_OBJECTS, true)
                        && $property->getType() !== 'Literal') {
                        $warnings[] = sprintf('accès dynamique à %s[...] (ligne %d)', $object->getName(), $line);
                    }

                    // [].constructor.constructor('code') redonne accès à Function sans écrire son nom.
                    // Les classes restent autorisées : "constructor() {}" n'est pas un MemberExpression.
                    $propertyName = match (true) {
                        !$node->getComputed() && $property->getType() === 'Identifier' => $property->getName(),
                        $node->getComputed() && $property->getType() === 'Literal' => $property->getValue(),
                        default => null,
                    };
                    if ($propertyName === 'constructor') {
                        $warnings[] = sprintf('accès à .constructor (ligne %d)', $line);
                    }
                    break;

                // setTimeout('code', ...) : une chaîne passée ici est évaluée comme eval()
                case 'CallExpression':
                    $callee = $node->getCallee();
                    $firstArgument = $node->getArguments()[0] ?? null;
                    if ($callee->getType() === 'Identifier'
                        && in_array($callee->getName(), self::STRING_EVALUATORS, true)
                        && $firstArgument !== null
                        && ($firstArgument->getType() === 'TemplateLiteral'
                            || ($firstArgument->getType() === 'Literal' && is_string($firstArgument->getValue())))) {
                        $warnings[] = sprintf('%s avec du code en chaîne (ligne %d)', $callee->getName(), $line);
                    }
                    break;
            }
        });

        return array_values(array_unique($warnings));
    }
}