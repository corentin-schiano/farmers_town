<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Accueil - Farmer's Towns</title>
  <link rel="stylesheet" href="assets/style/style_accueil.css">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
</head>

<body>
  <audio id="music" loop muted data-volume="1">
        <source src="../assets/music/the-beat-of-nature.mp3"/>
    </audio>
  <button id="btMute" onclick="musicPlay()">
        <span class="material-symbols-outlined">
            music_off
        </span>
    </button>
  <main class="home" aria-label="Page d’accueil">
    <img src="assets/images/logo_.png" alt="Logo du jeu" />
    <a class="btn-play" href="./game/connexion.php" role="button">
      <span class="material-symbols-outlined">play_arrow</span>
      JOUER
    </a>
  </main>
  <script src="./includes/js/music.js"></script>
</body>

</html>