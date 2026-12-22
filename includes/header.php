<?php
/**
 * Header HTML Bersama (Publik & Admin)
 * TPScoredinates | Geospatial Waste Information System
 */

declare(strict_types=1);

$pageTitle      = $pageTitle ?? 'TPScoredinates | Geospatial Waste Information System';
$basePrefix     = $basePrefix ?? '';
$includeLeaflet = $includeLeaflet ?? false;
$includeGeoman  = $includeGeoman ?? false;
$cssVersion     = @filemtime(__DIR__ . '/../assets/css/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="TPScoredinates: Geospatial Waste Information System untuk pemetaan koordinat fasilitas persampahan di Banjarmasin, Kalimantan Selatan.">
  <link rel="icon" type="image/svg+xml" href="<?= e($basePrefix) ?>assets/img/favicon.svg">

  <!-- Typography: Space Grotesk & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3.3 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

  <?php if ($includeLeaflet): ?>
  <!-- Leaflet 1.9.4 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
  <?php endif; ?>

  <?php if ($includeGeoman): ?>
  <!-- Leaflet-Geoman Free 2.20.9 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@geoman-io/leaflet-geoman-free@2.20.9/dist/leaflet-geoman.css">
  <?php endif; ?>

  <!-- TPScoredinates Minimalist Neo-Brutalism Design System -->
  <link rel="stylesheet" href="<?= e($basePrefix) ?>assets/css/style.css?v=<?= e((string)$cssVersion) ?>">
</head>
<body>
