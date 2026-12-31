(() => {
    "use strict";

    // The screen is loaded only in a browser that showed it keeps the wall: a frame without it reaches the door, and
    // one with it does not.
    const screen = document.getElementById("screen");
    const form = document.getElementById("open");
    const { journal, of } = form.dataset;

    // The journal waits for this word: without it, it says the door did not answer.
    parent.postMessage("open", journal);
    const frames = new Map();
    const reached = new Map();
    let settled = false;

    function settle(isWalled) {
        if (settled) return;
        settled = true;
        removeEventListener("message", hear);
        for (const frame of frames.values()) frame.remove();

        if (isWalled) return form.submit();

        screen.remove();
        document.getElementById("unfit").hidden = false;
    }

    function hear(event) {
        for (const [name, frame] of frames) {
            if (event.source === frame.contentWindow) reached.set(name, event.data === "reached");
        }

        if (reached.size === frames.size) settle(reached.get("open") === true && reached.get("walled") === false);
    }

    addEventListener("message", hear);

    for (const name of ["open", "walled"]) {
        const frame = document.createElement("iframe");
        frame.setAttribute("sandbox", "allow-scripts");
        frame.setAttribute("data-probe", name);
        frame.src = `/play/probe/${name}?of=${of}`;
        frames.set(name, frame);
        document.body.append(frame);
    }

    setTimeout(() => settle(false), 8000);

    // The journal that shows this page hears one thing more: that the screen is closed. It comes from the button here, from
    // Escape here, and from Escape in the screen, which the screen's own script passes up.
    function closed() {
        parent.postMessage("closed", journal);
    }

    addEventListener("message", (event) => {
        if (event.source === screen.contentWindow && event.data === "closed") closed();
    });

    addEventListener("keydown", (event) => {
        if (event.key === "Escape") closed();
    });

    document.getElementById("stop").addEventListener("click", () => {
        settled = true;
        screen.remove();
        closed();
    });
})();
