(() => {
    "use strict";

    // Only the shown screen is in the page, so its styles and ids are never mixed with those of another.
    const screens = new Map();
    for (const template of document.querySelectorAll("template[data-journal-screen]")) {
        screens.set(template.dataset.journalScreen, template);
    }

    const ownWays = "a[href], button, input, select, textarea, summary";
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

    // A link to a place in the screen scrolls to it here, as following it would add an entry to the journal's history.
    addEventListener("click", (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[href^="#"]') : null;
        if (link === null) return;

        event.preventDefault();
        document.getElementById(link.getAttribute("href").slice(1))?.scrollIntoView();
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

        for (const element of document.body.querySelectorAll("[data-screen]:not([tabindex]), [data-artifact]:not([tabindex])")) {
            if (!element.matches(ownWays)) element.setAttribute("tabindex", "0");
        }

        return true;
    }

    // No entry in the history for a screen: it would be one of the journal's own, which Back would have to get past.
    document.addEventListener("click", (event) => {
        const target = event.target instanceof Element ? event.target.closest("[data-screen], [data-artifact]") : null;
        if (target === null) return;

        // Another artifact is only named: the journal decides whether the person gets it.
        const artifact = target.getAttribute("data-artifact");
        if (artifact !== null) return parent.postMessage(`artifact:${artifact}`, "*");

        const name = target.getAttribute("data-screen");

        // Only the name goes up: the journal looks it up in the screens it knows.
        if (show(name)) parent.postMessage(`screen:${name}`, "*");
    });

    // The journal's own Back and Forward, which the page around this screen passes down.
    addEventListener("message", (event) => {
        if (event.source !== parent || typeof event.data !== "string" || !event.data.startsWith("screen:")) return;

        show(event.data.slice("screen:".length));
    });

    document.addEventListener("keydown", (event) => {
        const target = event.target;
        if (event.key !== "Enter" && event.key !== " ") return;
        if (!(target instanceof Element) || !target.matches("[data-screen], [data-artifact]") || target.matches(ownWays)) return;

        event.preventDefault();
        target.dispatchEvent(new MouseEvent("click", { bubbles: true }));
    });

    // The first name sent up says that this screen listens now, so the journal can pass down the one to start at.
    if (show(start)) parent.postMessage(`screen:${start}`, "*");
})();
