<?php

$lines = file('.env');
foreach ($lines as $line) {
  if (strpos(trim($line), '=') !== false) {
    list($key, $val) = explode('=', trim($line), 2);
    putenv("$key=$val");
  }
}

function fetchStructuredDataWithCache()
{
  $cacheDir = dirname(__DIR__) . "/tree";
  $timestampFile = "$cacheDir/timestamp";
  $dataFile = "$cacheDir/treedata.json";
  $textsDir = "$cacheDir/texts";

  $cacheDuration = 86400; // cache once a day
  $currentTime = time();

  if (!file_exists($cacheDir)) {
    mkdir($cacheDir, 0755, true);
  }

  if (!file_exists($textsDir)) {
    mkdir($textsDir, 0755, true);
  }

  if (file_exists($timestampFile) && file_exists($dataFile)) {
    $lastUpdated = intval(file_get_contents($timestampFile));
    $age = $currentTime - $lastUpdated;
    if ($age < $cacheDuration) {
      return file_get_contents($dataFile);
    }
  }

  $url = "https://ipaper.api.ipapercms.dk/V2/Paper.asmx/GetAllPapers";
  $params = [
    'plUsername' => 'Add here your Username',
    'plPassword' => 'Add here your Password',
    'paperID' => 'Add here your PaperId'
  ];

  $options = [
    'http' => [
      'header' => "Content-type: application/x-www-form-urlencoded\r\n",
      'method' => 'POST',
      'content' => http_build_query($params)
    ]
  ];

  $context = stream_context_create($options);
  $result = file_get_contents($url, false, $context);

  if ($result === FALSE || trim($result) === "") {
    throw new Exception("Failed to fetch from API or empty result");
  }

  $xml = simplexml_load_string($result);
  if ($xml === false || !isset($xml->data->category)) {
    throw new Exception("Invalid XML or <category> not found.");
  }

  $firstCategoryNode = $xml->data->category[0];

  function convertNode($node)
  {
    $isCategory = $node->getName() === 'category';

    $item = [
      'id' => (string) $node['id'],
      'name' => (string) $node['name'],
      'url' => (string) $node['url'],
      'category' => $isCategory ? 'folder' : 'paper'
    ];

    if ($isCategory) {
      $children = [];
      foreach ($node->children() as $child) {
        $children[] = convertNode($child);
      }
      if (!empty($children)) {
        $item['children'] = $children;
      }
    }

    return $item;
  }

  $converted = convertNode($firstCategoryNode);
  $json = json_encode($converted, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  file_put_contents($dataFile, $json);
  file_put_contents($timestampFile, $currentTime);

  function collectPaperNodes($node, &$papers)
  {
    if (isset($node['category']) && $node['category'] === 'paper') {
      $papers[] = $node;
    }
    if (isset($node['children']) && is_array($node['children'])) {
      foreach ($node['children'] as $child) {
        collectPaperNodes($child, $papers);
      }
    }
  }

  $papers = [];
  collectPaperNodes($converted, $papers);

  $validFilenames = [];

  foreach ($papers as $paper) {
    $paperId = $paper['id'];
    $paperName = $paper['name'];
    $paperUrl = $paper['url'];

    $slug = rtrim($paperUrl, '/');
    $lastSegment = basename($slug);
    $textFileName = "$textsDir/{$paperId}-{$lastSegment}.json";
    $validFilenames[] = $textFileName;

    $structureParams = [
      'plUsername' => 'Add here your Username',
      'plPassword' => 'Add here your Password',
      'paperID' => 'Add here your PaperId',
      'includeIndexedText' => 'True'
    ];

    $structureOptions = [
      'http' => [
        'header' => "Content-type: application/x-www-form-urlencoded\r\n",
        'method' => 'POST',
        'content' => http_build_query($structureParams)
      ]
    ];

    $structureContext = stream_context_create($structureOptions);
    $structureResult = file_get_contents(
      "https://ipaper.api.ipapercms.dk/V2/Paper.asmx/GetPaperStructure",
      false,
      $structureContext
    );

    if ($structureResult === false || trim($structureResult) === '') {
      continue;
    }

    $structureXml = simplexml_load_string($structureResult);
    if (!$structureXml || !isset($structureXml->data->paper)) {
      continue;
    }

    $code = (string) $structureXml->code ?? '';
    if (trim(strtoupper($code)) !== 'SUCCESS') {
      continue;
    }

    $paperNode = $structureXml->data->paper;
    $pages = [];
    foreach ($paperNode->pages->page as $page) {
      $pageId = (string) $page['id'];
      $pageNum = (string) $page['number'];
      $text = isset($page->text) ? trim((string) $page->text) : '';

      $viewerUrl = "https://viewer.ipaper.io" . $paperUrl . "?page=" . $pageNum;

      $pages[] = [
        'id' => $pageId,
        'number' => $pageNum,
        'text' => $text,
        'page_url' => $viewerUrl
      ];
    }

    $finalTextJson = [
      'catalog' => [
        'paper' => [
          'id' => $paperId,
          'name' => $paperName,
          'url' => "https://viewer.ipaper.io" . $paperUrl,
          'pages' => $pages
        ]
      ]
    ];

    file_put_contents($textFileName, json_encode($finalTextJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  }

  // ✅ Delete files not matching current papers (with debug)
  $existingFiles = glob("$textsDir/*.json");
  $deletedFiles = [];

  foreach ($existingFiles as $file) {
    if (!in_array($file, $validFilenames)) {
      unlink($file);
      $deletedFiles[] = basename($file);
    }
  }

  if (!empty($deletedFiles)) {
    echo "[DEBUG] Deleted outdated files:\n";
    foreach ($deletedFiles as $deleted) {
      echo " - $deleted\n";
    }
  }

  return $json;
}
