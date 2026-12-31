(() => {
    "use strict";

    // Only the shown screen is in the page, so its styles and ids are never mixed with those of another.
    const screens = new Map();
    for (const template of document.querySelectorAll("template[data-journal-screen]")) {
        screens.set(template.dataset.journalScreen, template);
    }

    const ownWays = "a, button, input, select, textarea, summary";
    const kept = new Map();
    const start = screens.keys().next().value;
    let shown;

    document.currentScript.remove();

    // A link opened by hand, from the menu, by the middle button, with a key held or by dragging it out, is not under
    // the wall of this page. All of these are stopped everywhere, as a link can stand where this script cannot see it.
    for (const type of ["contextmenu", "auxclick", "dragstart"]) {
        addEventListener(type, (event) => event.preventDefault(), true);
    }

    // Escape closes the screen, also while the design has the keys: it is heard here before any script of the design,
    // and only the word goes up.
    addEventListener("keydown", (event) => {
        if (event.key === "Escape") parent.postMessage("closed", "*");
    }, true);

    addEventListener("click", (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) event.preventDefault();
    }, true);

    function show(name) {
        const template = screens.get(name);
        if (template === undefined || name === shown) return false;

        if (shown !== undefined) {
            const nodes = [...document.body.childNodes];
            for (const node of nodes) node.remove();
            kept.set(shown, nodes);
        }

        shown = name;
        document.body.append(...(kept.get(name) ?? [document.importNode(template.content, true)]));
        scrollTo(0, 0);

        for (const element of document.body.querySelectorAll("[data-screen]:not([tabindex])")) {
            if (!element.matches(ownWays)) element.setAttribute("tabindex", "0");
        }

        return true;
    }

    // No entry in the history for a screen: it would be one of the journal's own, which Back would have to get past.
    document.addEventListener("click", (event) => {
        const target = event.target instanceof Element ? event.target.closest("[data-screen]") : null;
        if (target !== null) show(target.getAttribute("data-screen"));
    });

    document.addEventListener("keydown", (event) => {
        const target = event.target;
        if (event.key !== "Enter" && event.key !== " ") return;
        if (!(target instanceof Element) || !target.matches("[data-screen]") || target.matches(ownWays)) return;

        event.preventDefault();
        target.dispatchEvent(new MouseEvent("click", { bubbles: true }));
    });

    show(start);
})();
