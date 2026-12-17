<?php
$page_title       = $page_title       ?? SITE_NAME;
$page_description = $page_description ?? SITE_DESCRIPTION;
$page_canonical   = $page_canonical   ?? SITE_URL . $_SERVER['REQUEST_URI'];
$page_robots      = $page_robots      ?? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
$page_og_image    = $page_og_image    ?? SITE_URL . '/assets/img/og-cover.png';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-bs-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
<title><?= htmlspecialchars($page_title) ?></title>

<meta name="description" content="<?= htmlspecialchars($page_description) ?>">
<meta name="keywords" content="<?= htmlspecialchars(SITE_KEYWORDS) ?>">
<meta name="author" content="<?= htmlspecialchars(SITE_AUTHOR) ?>">
<meta name="robots" content="<?= htmlspecialchars($page_robots) ?>">
<meta name="googlebot" content="<?= htmlspecialchars($page_robots) ?>">
<meta name="revisit-after" content="1 days">
<meta name="rating" content="general">
<meta name="format-detection" content="telephone=no">
<link rel="canonical" href="<?= htmlspecialchars($page_canonical) ?>">
<link rel="alternate" hreflang="fa-ir" href="<?= htmlspecialchars($page_canonical) ?>">
<link rel="alternate" hreflang="x-default" href="<?= htmlspecialchars(SITE_URL) ?>/">

<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= htmlspecialchars(SITE_SHORT_NAME) ?>">
<meta property="og:title" content="<?= htmlspecialchars($page_title) ?>">
<meta property="og:description" content="<?= htmlspecialchars($page_description) ?>">
<meta property="og:url" content="<?= htmlspecialchars($page_canonical) ?>">
<meta property="og:image" content="<?= htmlspecialchars($page_og_image) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="fa_IR">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($page_title) ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($page_description) ?>">
<meta name="twitter:image" content="<?= htmlspecialchars($page_og_image) ?>">

<meta name="theme-color" content="#5865F2">
<meta name="color-scheme" content="dark">
<link rel="manifest" href="/manifest.webmanifest">

<link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
<link rel="alternate icon" href="/favicon.ico">
<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">

<link rel="preload" href="/assets/fonts/vazirmatn/vazirmatn-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/baloo/baloo-bhaijaan-2-arabic-700-normal.woff2" as="font" type="font/woff2" crossorigin>

<link rel="stylesheet" href="/assets/css/fonts.css?v=<?= filemtime(__DIR__ . '/../assets/css/fonts.css') ?>">
<link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.rtl.min.css">
<link rel="stylesheet" href="/assets/vendor/icons/bootstrap-icons.min.css">
<link rel="stylesheet" href="/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebApplication",
  "name": "<?= addslashes(SITE_SHORT_NAME) ?>",
  "alternateName": "<?= addslashes(SITE_NAME) ?>",
  "url": "<?= addslashes(SITE_URL) ?>",
  "description": "<?= addslashes(SITE_DESCRIPTION) ?>",
  "applicationCategory": "UtilitiesApplication",
  "operatingSystem": "Any",
  "offers": { "@type": "Offer", "price": "0", "priceCurrency": "USD" },
  "inLanguage": "fa-IR",
  "isAccessibleForFree": true
}
</script>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    { "@type": "ListItem", "position": 1, "name": "<?= addslashes(SITE_SHORT_NAME) ?>", "item": "<?= addslashes(SITE_URL) ?>/" }
  ]
}
</script>
</head>
<body>

<a href="#main-content" class="visually-hidden-focusable">رفتن به محتوای اصلی</a>

<nav class="navbar navbar-expand-lg upfa-navbar sticky-top" aria-label="منوی اصلی">
  <div class="container">
    <a class="navbar-brand upfa-brand" href="/" aria-label="<?= htmlspecialchars(SITE_SHORT_NAME) ?> — بازگشت به صفحه اصلی">
      <span class="upfa-logo" aria-hidden="true"><i class="bi bi-cloud-arrow-up-fill"></i></span>
      <span><?= htmlspecialchars(SITE_SHORT_NAME) ?></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="باز و بسته کردن منو">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="/#upload"><i class="bi bi-cloud-arrow-up-fill ms-1" aria-hidden="true"></i> آپلود فایل</a></li>
        <li class="nav-item"><a class="nav-link" href="/#my-uploads"><i class="bi bi-folder2-open ms-1" aria-hidden="true"></i> فایل‌های من</a></li>
        <li class="nav-item"><a class="nav-link" href="/#faq"><i class="bi bi-question-circle ms-1" aria-hidden="true"></i> سوالات متداول</a></li>
      </ul>
    </div>
  </div>
</nav>
<main id="main-content">
