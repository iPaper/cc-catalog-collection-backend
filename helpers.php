<?php
// helpers.php

function slugify($string) {
  $slug = preg_replace('/\s+/u', '-', trim($string));
  $slug = preg_replace('/[\p{C}]+/u', '', $slug);
  return mb_strtolower($slug, 'UTF-8');
}

function ShowContent($id, $location = 'body') {
  global $storedData;
  $target = findItemById($storedData, $id);

  if ($target && isset($target['children'])) {
    foreach ($target['children'] as $child) {
      if ($location === 'sidebar' && $child['category'] === 'paper') continue;

      if ($child['category'] === 'folder') {
        $icon = '<img src="media/folder.svg" class="folder" alt="Folder Icon" />';
        $chevron = $location === 'sidebar'
          ? '<img src="media/chevron.svg" class="chevron" alt="Arrow Icon" />'
          : '';

        $slug = slugify($child['name']);
        echo '<button class="item-button" data-id="' . htmlspecialchars($child['id']) . '" data-slug="' . htmlspecialchars($slug) . '">'
          . $icon
          . ' <p>' . htmlspecialchars($child['name']) . '</p>'
          . $chevron
          . '</button>';
      } elseif ($child['category'] === 'paper' && isset($child['url'])) {
        $baseUrl = 'https://viewer.ipaper.io' . $child['url'];
        $thumbnail = $baseUrl . 'Image.ashx?PageNumber=1&ImageType=Normal';

        renderPaperCard($child['name'], $baseUrl, $thumbnail);
      } else {
        echo '<p>❓ ' . htmlspecialchars($child['name']) . '</p>';
      }
    }
  }
}

function renderPaperCard($name, $url, $imageUrl) {
  echo '<a class="catalogue-link" href="' . htmlspecialchars($url) . '" target="_blank">';
  echo '<img src="' . htmlspecialchars($imageUrl) . '" alt="' . htmlspecialchars($name) . '">';
  echo '<p>' . htmlspecialchars($name) . '</p>';
  echo '</a>';
}

function findItemById($items, $id) {
  foreach ($items as $item) {
    if (isset($item['id']) && $item['id'] == $id) return $item;
    if (isset($item['children'])) {
      $found = findItemById($item['children'], $id);
      if ($found) return $found;
    }
  }
  return null;
}
