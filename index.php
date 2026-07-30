<?php
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/includes/fetchStructuredDataWithCache.php';



try {
  $json = fetchStructuredDataWithCache();
  $data = json_decode($json, true); // $data is now a PHP array tree
  // Use $data for rendering, searching, etc.
} catch (Exception $e) {
  echo "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Online Catalogue Collection</title>
  <link rel="stylesheet" href="style.css" />
  <link rel="icon" type="image/png" href="./media/favicon.png">
</head>

<body>
  <nav id="navbar">
    <img src="./media/iPaper.svg" alt="iPaper Logo" />
    <button id="search-button"><img src="./media/search.svg" alt="search" onclick="toggleNavbarSearch()" /></button>
    <div id="search-navbar-container" data-open="false">
      <input type="text" id="navbar-input" name="search-input" placeholder="Search..." />
      <button id="close-navbar-btn" onclick="deleteInput()">
        <img src="./media/close.svg" alt="Close" />
      </button>
    </div>
  </nav>
  <nav id="sidebar">
    <img src="./media/iPaper.svg" id="logo" alt="iPaper Logo" />
    <div id="input-container">
      <label for="search-input">
        <img src="./media/search.svg" alt="search" />
      </label>
      <input type="text" id="search-input" name="search-input" placeholder="Search..." />
      <button id="close-btn" class="hidden" onclick="deleteInput()">
        <img src="./media/close.svg" alt="Close" />
      </button>
    </div>
    <div data-content="tree" style="width:100%">
      <?php
      if (!empty($storedData) && isset($storedData[0]['id'])) {
        ShowContent($storedData[0]['id'], "sidebar");
      }
      ?>
    </div>
    <div class="sidebar-search hidden" data-content="search" style="width:100%">
      <h3>See all search results in the main area</h3>
      <img src="./media/arrow.svg" class="arrow-sidebar" alt="arrow">
    </div>
  </nav>
  <div id="body">
    <div id="header">
      <h1>Online Catalogue Collection</h1>
      <h2>With Flipbook cross-search</h2>
      <div data-content="tree" style="width:100%">
        <p>Welcome to the catalogue Library of iPaper</p>
        <p style="font-weight:bold;margin:1rem 0">Explore our different catalogues with only one click</p>
        <p style="display:inline;">Check our website clicking</p>
        <a class="link" href="https://www.ipaper.io/" target="_blank">Here</a>
        <div style="margin-bottom:1.5rem;"></div>
        <div id="breadcrumbs"></div>
      </div>
      <div data-content="search" class="hidden" style="width:100%">
        <p>Search: <span style="font-weight:600;" id="search-value"></span></p>
      </div>
    </div>

    <div id="tree-content" data-content="tree"></div>
    <div id="search-content" class="hidden" data-content="search"></div>
  </div>
  <script src="scripts/app.js"></script>
  <script src="scripts/handleSearch.js"></script>
</body>

</html>