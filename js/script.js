document.addEventListener("DOMContentLoaded", () => {
    if (window.lucide) {
        lucide.createIcons();
    } else {
        console.error("Lucide failed to load.");
    }
});