<?php
// render.php
require_once 'data.php';
require_once 'helpers.php';

function findItemByPathWithTrail($items, $slugParts) {
  $currentLevel = $items;
  $trail = [];

  foreach ($slugParts as $slug) {
    $match = null;
    foreach ($currentLevel as $item) {
      if (isset($item['name']) && slugify($item['name']) === $slug) {
        $match = $item;
        break;
      }
    }
    if (!$match) {
      return [null, $trail];
    }
    $trail[] = $match;
    $currentLevel = isset($match['children']) ? $match['children'] : [];
  }

  return [end($trail), $trail];
}

if (isset($_GET['root']) && $_GET['root'] == '1') {
  if (!empty($storedData) && isset($storedData[0]['id'])) {
    ShowContent($storedData[0]['id'], 'body');
    echo "<script>window._breadcrumbTrail = [];</script>";
  }
  exit;
}

if (isset($_GET['path'])) {
  $raw = urldecode($_GET['path']);
  $slugs = array_filter(explode('/', $raw));
  $slugs = array_map('slugify', $slugs);

  list($target, $trail) = findItemByPathWithTrail($storedData[0]['children'], $slugs);

  if ($target && isset($target['id'])) {
    ShowContent($target['id'], 'body');

    // Pass breadcrumb trail to JS
    echo "<script>window._breadcrumbTrail = [";
    foreach ($trail as $index => $item) {
      $safeName = addslashes($item['name']);
      $slug = slugify($item['name']);
      echo "{ name: '{$safeName}', slug: '{$slug}' }";
      if ($index < count($trail) - 1) echo ", ";
    }
    echo "];</script>";
  } else {
    echo "<p>❌ Folder not found. Check path or slugs.</p>";
    echo "<script>window._breadcrumbTrail = [];</script>";
  }
  exit;
}
