(() => {
    "use strict";

    // The playing file of a public copy. Only the shown screen is in the page, so its styles and ids are never mixed
    // with those of another. No press or key of the visitor reaches it: the page around it passes places as numbers,
    // which become events here.
    const screens = new Map();
    for (const template of document.querySelectorAll("template[data-journal-screen]")) {
        screens.set(template.dataset.journalScreen, template);
    }

    const names = [...screens.keys()];
    const kept = new Map();
    let shown;
    let pressed = null;

    document.currentScript.remove();

    for (const type of ["contextmenu", "auxclick", "dragstart", "submit"]) {
        addEventListener(type, (event) => event.preventDefault(), true);
    }

    // A link to a place in the screen scrolls to it here; any other link leads nowhere.
    addEventListener("click", (event) => {
        const link = event.target instanceof Element ? event.target.closest("a[href]") : null;
        if (link === null) return;

        event.preventDefault();
        const to = link.getAttribute("href");
        if (to.startsWith("#")) document.getElementById(to.slice(1))?.scrollIntoView();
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

        return true;
    }

    document.addEventListener("click", (event) => {
        const target = event.target instanceof Element ? event.target.closest("[data-screen]") : null;
        if (target === null) return;

        // Only the number of the screen goes up.
        const name = target.getAttribute("data-screen");
        if (show(name)) parent.postMessage(`screen:${names.indexOf(name) + 1}`, "*");
    });

    function send(target, Type, type, at, more) {
        const event = new Type(type, {
            bubbles: true,
            cancelable: true,
            composed: true,
            view: window,
            clientX: at.x,
            clientY: at.y,
            screenX: at.x,
            screenY: at.y,
            ...more,
        });

        target.dispatchEvent(event);

        return !event.defaultPrevented;
    }

    function pointer(target, type, mouse, at, buttons) {
        const more = { button: 0, buttons };
        send(target, PointerEvent, type, at, { ...more, pointerId: 1, pointerType: "mouse", isPrimary: true });
        send(target, MouseEvent, mouse, at, more);
    }

    function scrollerOf(element, by) {
        for (let each = element; each instanceof Element; each = each.parentElement) {
            const style = getComputedStyle(each);
            const down = by.y !== 0 && each.scrollHeight > each.clientHeight && /auto|scroll/.test(style.overflowY);
            const across = by.x !== 0 && each.scrollWidth > each.clientWidth && /auto|scroll/.test(style.overflowX);

            if (down || across) return each;
        }

        return document.scrollingElement;
    }

    const acts = {
        press(target, at) {
            pressed = target;
            pointer(target, "pointerdown", "mousedown", at, 1);
        },
        move(target, at) {
            pointer(target, "pointermove", "mousemove", at, pressed === null ? 0 : 1);
        },
        lift(target, at) {
            pointer(target, "pointerup", "mouseup", at, 0);

            // As a browser does: a click goes to what holds both the press and the release.
            let both = pressed;
            while (both !== null && !both.contains(target)) both = both.parentElement;
            if (both !== null) send(both, MouseEvent, "click", at, { button: 0, detail: 1 });
            pressed = null;
        },
        wheel(target, at, by) {
            const delta = { deltaX: by.x, deltaY: by.y };
            if (send(target, WheelEvent, "wheel", at, delta)) scrollerOf(target, by)?.scrollBy(by.x, by.y);
        },
    };

    const number = (value) => (Number.isFinite(value) ? value : 0);

    addEventListener("message", (event) => {
        const data = event.data;
        if (event.source !== parent || typeof data !== "object" || data === null) return;
        if (!Object.hasOwn(acts, data.type)) return;

        const at = { x: number(data.x), y: number(data.y) };
        const target = document.elementFromPoint(at.x, at.y) ?? document.body;

        acts[data.type](target, at, { x: number(data.dx), y: number(data.dy) });
    });

    show(names[0]);
})();
