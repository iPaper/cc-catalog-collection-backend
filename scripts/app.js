function updateSidebarActiveButton() {
  const hash = window.location.hash.substring(1);
  const hashParts = hash.split("/");
  const activeSlug =
    hashParts.length === 1 && !hash.startsWith("search=")
      ? decodeURIComponent(hashParts[0])
      : null;

  document.querySelectorAll("#sidebar .item-button").forEach((button) => {
    const slug = button.getAttribute("data-slug");
    if (slug === activeSlug) {
      button.classList.add("active");
    } else {
      button.classList.remove("active");
    }
  });
}

document.addEventListener("DOMContentLoaded", () => {
  document.body.addEventListener("click", async (e) => {
    if (e.target.closest(".item-button")) {
      const button = e.target.closest(".item-button");
      const folderName = button
        .querySelector("p")
        ?.innerText?.toLowerCase()
        .trim()
        .replace(/\s+/g, "-");

      const isSidebar = button.closest("#sidebar") !== null;

      const newPath = isSidebar
        ? folderName
        : window.location.hash.substring(1)
        ? `${window.location.hash.substring(1)}/${folderName}`
        : folderName;

      window.location.hash = newPath;
    }
  });

  const hashPath = window.location.hash?.substring(1);
  if (hashPath && !hashPath.startsWith("search=")) {
    loadContentByPath(hashPath);
  } else if (!hashPath) {
    loadRootContent();
  }
  updateSidebarActiveButton();

  window.addEventListener("hashchange", () => {
    const hash = window.location.hash;
    if (hash.startsWith("#search=")) return;

    const path = hash.substring(1);
    if (path) {
      loadContentByPath(path);
    } else {
      loadRootContent();
    }
    updateSidebarActiveButton();
  });

  async function loadContentByPath(path) {
    try {
      const response = await fetch(`render.php?path=${encodeURIComponent(path)}`);
      const html = await response.text();

      const tempDiv = document.createElement("div");
      tempDiv.innerHTML = html;

      const script = tempDiv.querySelector("script");
      if (script) {
        eval(script.textContent);
        script.remove();
      }

      document.getElementById("tree-content").innerHTML = tempDiv.innerHTML;
      updateBreadcrumbsFromTrail();
    } catch (error) {
      console.error("Failed to load content:", error);
    }
  }

  async function loadRootContent() {
    try {
      const response = await fetch("render.php?root=1");
      const html = await response.text();

      const tempDiv = document.createElement("div");
      tempDiv.innerHTML = html;

      const script = tempDiv.querySelector("script");
      if (script) {
        eval(script.textContent);
        script.remove();
      }

      document.getElementById("tree-content").innerHTML = tempDiv.innerHTML;
      updateBreadcrumbsFromTrail();
    } catch (error) {
      console.error("Failed to load root content:", error);
    }
  }

  function updateBreadcrumbsFromTrail() {
    const container = document.getElementById("breadcrumbs");
    container.innerHTML = "";

    const trail = window._breadcrumbTrail || [];

    const label = document.createElement("p");
    label.innerText = "You are here";
    label.style.display = "inline";
    label.style.marginRight = "8px";
    container.appendChild(label);

    const homeLink = document.createElement("a");
    homeLink.className = "link";
    homeLink.href = "./";
    homeLink.innerText = "Home";
    container.appendChild(homeLink);

    trail.forEach((node, index) => {
      const chevron = document.createElement("img");
      chevron.src = "media/chevron.svg";
      chevron.className = "breadcrumb-chevron";
      chevron.alt = ">";
      container.appendChild(chevron);

      const link = document.createElement("a");
      link.className = "link";
      const path = trail
        .slice(0, index + 1)
        .map((p) => p.slug)
        .join("/");
      link.href = `#${path}`;
      link.innerText = node.name;
      container.appendChild(link);
    });
  }
});
