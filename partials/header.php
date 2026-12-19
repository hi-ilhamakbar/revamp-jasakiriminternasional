<?php
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../lib/visitor_log.php';
log_visit();

// Expects $title, $description, $active (the page name, e.g. index, about, privacy) from the page.
$nav = ['index' => 'Home', 'about' => 'About Us', 'services' => 'Services', 'contact' => 'Contact'];
$canonical = 'https://jasakiriminternasional.id/' . ($active === 'index' ? '' : $active);
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($title) ?></title>
    <meta name="description" content="<?= htmlspecialchars($description) ?>">
    <link rel="canonical" href="<?= $canonical ?>">
    <link rel="icon" type="image/x-icon" href="ico/favicon.ico">
    <link rel="apple-touch-icon" href="ico/apple-touch-icon.png">

    <link rel="stylesheet" href="fonts/poppins/poppins.css">
    <link rel="stylesheet" href="fonts/icomoon/style.css">
    <link rel="stylesheet" href="fonts/flaticon/font/flaticon.css">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/owl.theme.default.min.css">
    <link rel="stylesheet" href="css/aos.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/custom.css">
  </head>
  <body>

  <div class="site-wrap">

    <div class="site-mobile-menu">
      <div class="site-mobile-menu-header">
        <div class="site-mobile-menu-close mt-3">
          <span class="icon-close2 js-menu-toggle"></span>
        </div>
      </div>
      <div class="site-mobile-menu-body"></div>
    </div>

    <header class="site-navbar py-2" role="banner">
      <div class="container">
        <div class="row align-items-center">
          <div class="col-9 col-xl-3">
            <a href="/" class="site-logo-link"><img src="images/logo.png" alt="Shiro Xpress International" height="48"></a>
          </div>
          <div class="col-12 col-md-9 d-none d-xl-block">
            <nav class="site-navigation position-relative text-right" role="navigation">
              <ul class="site-menu js-clone-nav mx-auto d-none d-lg-block">
                <?php foreach ($nav as $href => $label): ?>
                <li<?= $href === $active ? ' class="active"' : '' ?>><a href="<?= $href === 'index' ? '/' : $href ?>"><?= $label ?></a></li>
                <?php endforeach; ?>
              </ul>
            </nav>
          </div>
          <div class="col-3 d-inline-block d-xl-none text-right py-2"><a href="#" class="site-menu-toggle js-menu-toggle" aria-label="Open menu"><span class="icon-menu h3"></span></a></div>
        </div>
      </div>
    </header>
