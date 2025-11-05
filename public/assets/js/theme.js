// Theme management
class ThemeManager {
  constructor() {
    this.theme = localStorage.getItem("theme") || "light";
    this.init();
  }

  init() {
    this.applyTheme(this.theme);
    this.createToggleButton();
  }

  applyTheme(theme) {
    document.documentElement.setAttribute("data-theme", theme);
    localStorage.setItem("theme", theme);
  }

  toggleTheme() {
    this.theme = this.theme === "light" ? "dark" : "light";
    this.applyTheme(this.theme);
    this.updateToggleButton();
  }

  createToggleButton() {
    // Remove existing toggle button if any
    const existingToggle = document.querySelector(".theme-toggle");
    if (existingToggle) {
      existingToggle.remove();
    }

    const toggleBtn = document.createElement("button");
    toggleBtn.className = "theme-toggle";
    toggleBtn.innerHTML = this.theme === "light" ? "🌙" : "☀️";
    toggleBtn.setAttribute(
      "title",
      this.theme === "light" ? "Switch to Dark Mode" : "Switch to Light Mode"
    );
    toggleBtn.addEventListener("click", () => this.toggleTheme());

    document.body.appendChild(toggleBtn);
  }

  updateToggleButton() {
    const toggleBtn = document.querySelector(".theme-toggle");
    if (toggleBtn) {
      toggleBtn.innerHTML = this.theme === "light" ? "🌙" : "☀️";
      toggleBtn.setAttribute(
        "title",
        this.theme === "light" ? "Switch to Dark Mode" : "Switch to Light Mode"
      );
    }
  }
}

// Initialize theme manager when DOM is loaded
document.addEventListener("DOMContentLoaded", function () {
  window.themeManager = new ThemeManager();
});
