<?php
// data.php

function fetchStructuredData() {
  $dataFile = __DIR__ . "/tree/treedata.json";

  if (!file_exists($dataFile)) {
    throw new Exception("Cached data not found at $dataFile");
  }

  $json = file_get_contents($dataFile);
  $data = json_decode($json, true);

  if (!$data) {
    throw new Exception("Failed to decode cached JSON");
  }

  return [$data]; // Maintain same array-wrapped structure
}

// New behavior: if ?list=1, return JSON file list for search
if (isset($_GET['list']) && $_GET['list'] === '1') {
  $textsDir = __DIR__ . '/tree/texts';
  $files = array_filter(scandir($textsDir), fn($f) => str_ends_with($f, '.json'));
  header('Content-Type: application/json');
  echo json_encode(array_values($files));
  exit;
}

$storedData = fetchStructuredData();
