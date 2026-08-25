// Main System JavaScript
document.addEventListener("DOMContentLoaded", function () {
  // Highlight active menu link
  const currentPath = window.location.pathname;
  const navLinks = document.querySelectorAll(".dmu-nav-item");
  navLinks.forEach((link) => {
    if (link.getAttribute("href") && currentPath.includes(link.getAttribute("href"))) {
      link.classList.add("active");
    }
  });
});

function printGradeReport() {
  window.print();
}
