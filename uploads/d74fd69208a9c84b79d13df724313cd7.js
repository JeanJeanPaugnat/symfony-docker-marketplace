// Filtre p5.js : mosaïque de pixels colorés qui réagit à la souris
// Bouge la souris horizontalement pour changer la taille des pixels,
// verticalement pour changer la palette de couleurs.

let tileSize = 20;

function setup() {
  createCanvas(600, 400);
  noStroke();
  colorMode(HSB, 360, 100, 100);
}

function draw() {
  // Taille des carrés : entre 5 et 60 px selon la position X de la souris
  tileSize = floor(map(mouseX, 0, width, 5, 60, true));

  // Teinte de base : selon la position Y de la souris
  const baseHue = map(mouseY, 0, height, 0, 360, true);

  for (let x = 0; x < width; x += tileSize) {
    for (let y = 0; y < height; y += tileSize) {
      // Bruit de Perlin : donne un motif organique qui évolue dans le temps
      const n = noise(x * 0.01, y * 0.01, frameCount * 0.01);
      const hue = (baseHue + n * 120) % 360;

      fill(hue, 70, 40 + n * 60);
      rect(x, y, tileSize, tileSize);
    }
  }
}

// Appuie sur "s" pour enregistrer une capture du filtre
function keyPressed() {
  if (key === 's') {
    saveCanvas('mon-filtre', 'png');
  }
}
