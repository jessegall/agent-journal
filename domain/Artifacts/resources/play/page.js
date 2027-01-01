(() => {
    "use strict";

    // The screen is loaded only in a browser that showed it keeps the wall: a frame without it reaches the door, and
    // one with it does not.
    const screen = document.getElementById("screen");
    const wait = document.getElementById("wait");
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

        if (isWalled) {
            screen.addEventListener("load", () => wait.remove(), { once: true });

            return form.submit();
        }

        screen.parentElement.remove();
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

    // Two more words pass, and only in this shape: the screen that is shown goes up, and the one to show comes down.
    const naming = /^screen:[A-Za-z0-9][A-Za-z0-9_-]{0,99}$/;
    const isNaming = (data) => typeof data === "string" && naming.test(data);
    // A link to another artifact only goes up: nothing of it comes down.
    const linking = /^artifact:[0-9A-Za-z]{26}(\/[A-Za-z0-9][A-Za-z0-9_-]{0,99})?$/;
    const isLinking = (data) => typeof data === "string" && linking.test(data);

    addEventListener("message", (event) => {
        if (event.source === screen.contentWindow) {
            if (event.data === "closed") closed();
            // A link goes on only just after a press inside this design: the door is new for each one.
            const isPressed = navigator.userActivation?.isActive === true;
            if (isNaming(event.data) || (isPressed && isLinking(event.data))) parent.postMessage(event.data, journal);

            return;
        }

        if (event.source !== parent || event.origin !== journal || !isNaming(event.data)) return;

        screen.contentWindow.postMessage(event.data, "*");
    });

    addEventListener("keydown", (event) => {
        if (event.key === "Escape") closed();
    });

    document.getElementById("stop").addEventListener("click", () => {
        settled = true;
        wait.remove();
        screen.remove();
        closed();
    });
})();
