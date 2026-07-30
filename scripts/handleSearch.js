// 📁 scripts/handleSearch.js

const searchInput = document.getElementById("search-input"); // desktop
const closeBtn = document.getElementById("close-btn");

const navbarInput = document.getElementById("navbar-input"); // mobile
const closeNavbarBtn = document.getElementById("close-navbar-btn");
const searchNavbarContainer = document.getElementById("search-navbar-container");

const treeContent = document.getElementById("tree-content");
const searchContent = document.getElementById("search-content");

const treeEls = document.querySelectorAll('[data-content="tree"]');
const searchEls = document.querySelectorAll('[data-content="search"]');

let isSyncing = false;

function syncInputs(source, target) {
  if (isSyncing) return;
  isSyncing = true;
  target.value = source.value;
  isSyncing = false;
}

function openNavbarSearch() {
  searchNavbarContainer.setAttribute("data-open", "true");
}

function closeSearch() {
  searchInput.value = "";
  navbarInput.value = "";

  closeBtn.classList.add("hidden");
  searchNavbarContainer.setAttribute("data-open", "false");

  treeEls.forEach((el) => el.classList.remove("hidden"));
  searchEls.forEach((el) => el.classList.add("hidden"));

  if (window.location.hash.startsWith("#search=")) {
    window.location.hash = "";
  }
}

function toggleNavbarSearch() {
  const isOpen = searchNavbarContainer.getAttribute("data-open") === "true";

  if (isOpen) {
    closeSearch();
  } else {
    openNavbarSearch();
  }
}

window.toggleNavbarSearch = toggleNavbarSearch;

function toggleCloseButtonVisibility() {
  const isEmpty = searchInput.value.trim() === "";

  if (isEmpty) {
    closeBtn.classList.add("hidden");
    treeEls.forEach((el) => el.classList.remove("hidden"));
    searchEls.forEach((el) => el.classList.add("hidden"));

    if (window.location.hash.startsWith("#search=")) {
      window.location.hash = "";
    }

    return;
  }

  closeBtn.classList.remove("hidden");
}

function deleteInput() {
  closeSearch();
}

function handleSearchEnter(e) {
  if (e.key === "Enter") {
    const query = searchInput.value.trim();
    if (query !== "") {
      const encoded = encodeURIComponent(query);
      window.location.hash = `search=${encoded}`;
    }
  }
}

function performSearchFromHash() {
  const hash = window.location.hash.substring(1);
  if (!hash.startsWith("search=")) return;

  const raw = hash.split("=")[1] || "";
  const query = decodeURIComponent(raw).trim().toLowerCase();

  if (!query) return;

  openNavbarSearch();
  treeEls.forEach((el) => el.classList.add("hidden"));
  searchEls.forEach((el) => el.classList.remove("hidden"));
  toggleCloseButtonVisibility();

  const valueTarget = document.getElementById("search-value");
  if (valueTarget) valueTarget.textContent = query;

  fetch("data.php?list=1")
    .then((res) => res.json())
    .then((files) => {
      searchContent.innerHTML = "";
      let matches = 0;

      Promise.all(
        files.map((file) =>
          fetch("tree/texts/" + file)
            .then((res) => res.json())
            .catch(() => null)
        )
      ).then((jsons) => {
        jsons.forEach((data) => {
          if (!data || !data.catalog?.paper) return;
          const paper = data.catalog.paper;
          const pages = paper.pages || [];

          const match = pages.some((p) =>
            p.text?.toLowerCase().includes(query)
          );
          if (!match) return;

          matches++;

          const link =
            paper.url +
            `?GoToAndHighlightFirstSearchResult=${encodeURIComponent(query)}`;
          const thumb =
            paper.url + "Image.ashx?PageNumber=1&ImageType=Normal";

          const div = document.createElement("div");
          div.className = "catalogue-link-wrapper";
          div.innerHTML = `
            <a class="catalogue-link" href="${link}" target="_blank">
              <img src="${thumb}" alt="${paper.name}" />
              <p>${paper.name}</p>
            </a>
          `;
          searchContent.appendChild(div);
        });

        if (matches === 0) {
          searchContent.innerHTML = `<p>No results</p>`;
        }
      });
    });
}

// Sync inputs across views
searchInput.addEventListener("input", () => {
  syncInputs(searchInput, navbarInput);
  toggleCloseButtonVisibility();
  if (searchInput.value.trim() === "") {
    closeSearch();
  }
});

navbarInput.addEventListener("input", () => {
  syncInputs(navbarInput, searchInput);
});

closeBtn.addEventListener("click", closeSearch);
closeNavbarBtn.addEventListener("click", closeSearch);

// Init
document.addEventListener("DOMContentLoaded", () => {
  toggleCloseButtonVisibility();
  performSearchFromHash();

  searchInput.addEventListener("keydown", handleSearchEnter);
  window.addEventListener("hashchange", performSearchFromHash);
});
