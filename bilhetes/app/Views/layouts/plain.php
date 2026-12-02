<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(isset($title) ? $title : 'Entrar') ?> · Bilhetes TAX TALK</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= e(rtrim(cfg('site_url'), '/')) ?>/favicon.ico">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;display=swap">
<link rel="stylesheet" href="<?= e(asset('css/bilhetes.css')) ?>">
</head>
<body class="bl ad ad-auth">
<main class="ad-auth-card">
  <span class="bl-logo ad-auth-logo"><span>TAX</span> <b>TALK</b></span>
  <p class="ad-auth-sub">Bilheteira · Painel</p>
  <?= flash_html() ?>
  <?= $content ?>
</main>
</body>
</html>
