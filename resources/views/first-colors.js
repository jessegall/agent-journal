(() => {
    let chosen = null;

    try {
        chosen = localStorage.getItem("appearance");
    } catch {
        // A browser that keeps nothing shows the scheme of the system.
    }

    const prefersDark = matchMedia("(prefers-color-scheme: dark)").matches;

    document.documentElement.classList.toggle("dark", chosen === "dark" || (chosen !== "light" && prefersDark));
})();
