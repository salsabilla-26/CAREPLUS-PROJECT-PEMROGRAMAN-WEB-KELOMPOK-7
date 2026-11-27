<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b1f44">
    <title>CARE+ - Konsultasi dan Pesan Obat Online</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="pb">Teman sehat Anda, setiap hari</div>
<header class="hd">
    <div class="wrap nav">
        <a class="lg" href="index.php" aria-label="CARE+ Beranda">CARE<img src="assets/careplus-logo.png" alt="" width="35" height="35"></a>
        <nav class="dnav" aria-label="Navigasi utama">
            <a href="index.php#layanan">Layanan</a>
            <a href="index.php?page=catalog">Katalog obat</a>
            <a href="index.php#cara">Cara pesan</a>
        </nav>
        <span class="sp"></span>
        <?php if ($user): ?>
            <a class="link user-nav" href="index.php?page=dashboard"><?= h($user['name']) ?></a>
            <form method="post" class="logout-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="logout">
                <button class="btn s" type="submit">Keluar</button>
            </form>
        <?php else: ?>
            <a class="link" href="index.php?page=login">Masuk</a>
            <a class="btn dsk" href="index.php?page=register">Daftar</a>
        <?php endif; ?>
        <button class="burger" type="button" aria-label="Buka menu" aria-expanded="false" onclick="const m=document.querySelector('.menu');m.classList.toggle('on');this.setAttribute('aria-expanded',m.classList.contains('on'))">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>
    <nav class="menu" aria-label="Menu seluler">
        <a href="index.php#layanan">Layanan</a>
        <a href="index.php?page=catalog">Katalog obat</a>
        <a href="index.php#cara">Cara pesan</a>
        <?php if (!$user): ?><a href="index.php?page=register">Daftar akun</a><?php endif; ?>
    </nav>
</header>
<main>
<?php if ($flash): ?>
    <div class="wrap flash-wrap"><div class="flash <?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div></div>
<?php endif; ?>
