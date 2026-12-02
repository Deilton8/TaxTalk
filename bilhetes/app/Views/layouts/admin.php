<?php
$user  = \App\Core\Auth::user();
$isAdm = \App\Core\Auth::can('admin');
$nav   = [];
if ($isAdm) {
    $nav = [['dashboard', '/admin', 'Painel'], ['events', '/admin/eventos', 'Eventos'], ['orders', '/admin/pedidos', 'Pedidos'], ['checkin', '/admin/portaria', 'Portaria'], ['settings', '/admin/definicoes', 'Definições']];
} else {
    $nav = [['checkin', '/admin/portaria', 'Portaria']];
}
$active = isset($active) ? $active : '';
?><!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(isset($title) ? $title : 'Painel') ?> · Bilhetes TAX TALK</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= e(rtrim(cfg('site_url'), '/')) ?>/favicon.ico">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;display=swap">
<link rel="stylesheet" href="<?= e(asset('css/bilhetes.css')) ?>">
<script src="<?= e(asset('js/bilhetes.js')) ?>" defer></script>
<?php if (!empty($scripts)): foreach ($scripts as $s): ?><script src="<?= e(asset($s)) ?>" defer></script><?php endforeach; endif; ?>
</head>
<body class="bl ad" data-csrf="<?= e(\App\Core\Csrf::token()) ?>">
<a class="bl-skip" href="#conteudo">Saltar para o conteúdo</a>
<header class="ad-top"><button type="button" class="ad-burger" data-nav-toggle aria-label="Abrir menu" aria-expanded="false" aria-controls="ad-side">☰</button><span class="bl-logo"><span>TAX</span> <b>TALK</b></span><span class="ad-top-t"><?= e(isset($title) ? $title : '') ?></span></header>
<div class="ad-shell">
  <aside class="ad-side" id="ad-side">
    <a class="bl-logo ad-logo" href="<?= e(url('/admin')) ?>"><span>TAX</span> <b>TALK</b><small>Bilhetes</small></a>
    <nav aria-label="Menu do painel">
      <?php foreach ($nav as $n): ?><a href="<?= e(url($n[1])) ?>"<?= $active === $n[0] ? ' class="is-active" aria-current="page"' : '' ?>><?= e($n[2]) ?></a><?php endforeach; ?>
    </nav>
    <div class="ad-user">
      <strong><?= e($user['name'] !== '' ? $user['name'] : 'Utilizador') ?></strong><span><?= e($user['email']) ?> · <?= $isAdm ? 'Administrador' : 'Portaria' ?></span>
      <a class="ad-site" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Ver bilheteira</a>
      <form method="post" action="<?= e(url('/admin/logout')) ?>"><?= csrf_field() ?><button type="submit" class="ad-logout">Terminar sessão</button></form>
    </div>
  </aside>
  <main class="ad-main" id="conteudo"><div class="ad-wrap">
    <?= flash_html() ?>
    <?= $content ?>
  </div></main>
</div>
</body>
</html>
