<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;


class EmailController extends AbstractController
{
    #[Route('/send-mail', name: 'app_send_mail')]
    public function sendEmail(MailerInterface $mailer): Response
    {
        $email = (new Email())
            ->from('hello@votresite.com')
            ->to('client@example.com')
            // ->cc('cc@example.com')
            // ->bcc('bcc@example.com')
            // ->replyTo('support@votresite.com')
            ->subject('Confirmation de votre action')
            ->text('Bonjour, votre action a bien été prise en compte.')
            ->html('<p>Bonjour, votre action a bien été <strong>prise en compte</strong>.</p>');

        $mailer->send($email);

        return new Response('Email envoyé avec succès !');
    }
}