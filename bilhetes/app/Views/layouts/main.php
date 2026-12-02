<?php
$pageTitle = isset($title) && $title !== '' ? $title : (string) cfg('app_name');
$desc      = isset($metaDescription) && $metaDescription !== '' ? $metaDescription : 'Bilhetes para os eventos do TAX TALK. Compre com M-Pesa e receba os bilhetes por e-mail.';
$robots    = !empty($noindex) ? 'noindex, nofollow' : 'index, follow';
$site      = rtrim((string) cfg('site_url'), '/');
?><!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | TAX TALK</title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<meta name="color-scheme" content="light">
<link rel="icon" href="<?= e($site) ?>/favicon.ico">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;display=swap">
<link rel="stylesheet" href="<?= e(asset('css/bilhetes.css')) ?>">
<script src="<?= e(asset('js/qr.js')) ?>" defer></script>
<script src="<?= e(asset('js/bilhetes.js')) ?>" defer></script>
</head>
<body class="bl">
<a class="bl-skip" href="#conteudo">Saltar para o conteúdo</a>
<header class="bl-top bl-noprint">
  <div class="bl-wrap bl-top-in">
    <a class="bl-logo" href="<?= e(url('/')) ?>" aria-label="TAX TALK · Bilhetes"><span>TAX</span> <b>TALK</b><small>Bilhetes</small></a>
    <nav class="bl-nav" aria-label="Principal">
      <a href="<?= e(url('/')) ?>">Eventos</a>
      <a href="<?= e($site) ?>/" class="bl-nav-site">Voltar ao site</a>
    </nav>
  </div>
</header>
<main id="conteudo">
  <?php $fl = flash_html(); if ($fl !== ''): ?><div class="bl-wrap bl-flash"><?= $fl ?></div><?php endif; ?>
  <?= $content ?>
</main>
<footer class="bl-foot bl-noprint">
  <div class="bl-wrap bl-foot-in">
    <p>© <?= date('Y') ?> TAX TALK — Conhecimento que impulsiona negócios.</p>
    <p><a href="<?= e($site) ?>/politica-de-privacidade/">Privacidade</a> · <a href="mailto:<?= e(cfg('support_email')) ?>">Apoio: <?= e(cfg('support_email')) ?></a></p>
  </div>
</footer>
</body>
</html>
