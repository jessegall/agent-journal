/**
 * What is crooked on the settings page that is open, measured in its boxes: runs in the browser, so it may use nothing
 * from outside itself. Each fault is one sentence with what it is about and where it stands.
 */
export function measuredFaults(): string[] {
    const PAD_WIDE = 32;
    const PAD_PHONE = 16;
    const WIDE_FROM = 672;
    const LEAST_DIVIDER = 64;
    const SLACK = 1;

    const faults: string[] = [];
    const page = document.querySelector<HTMLElement>("[data-settings-page]");
    const scroll = document.querySelector<HTMLElement>("[data-settings-scroll]");
    const column = scroll?.parentElement;

    if (!page || !scroll || !column || column.clientWidth === 0) return faults;

    const edge = column.getBoundingClientRect();
    const pad = page.clientWidth >= WIDE_FROM ? PAD_WIDE : PAD_PHONE;
    const left = edge.left + pad;
    const right = edge.right - pad;

    function nameOf(element: Element): string {
        const mark = [...element.attributes].find(
            ({ name }) => name.startsWith("data-") && !name.startsWith("data-v-"),
        );
        const words = (element.textContent ?? "").replace(/\s+/g, " ").trim().slice(0, 40);

        return `<${element.tagName.toLowerCase()}${mark ? ` ${mark.name}` : ""}> "${words}"`;
    }

    function isShown(element: Element): boolean {
        return element.checkVisibility({ opacityProperty: true, visibilityProperty: true });
    }

    function hasLine(style: CSSStyleDeclaration, side: "Top" | "Bottom" | "Left" | "Right"): boolean {
        const color = style[`border${side}Color`];

        return (
            Number.parseFloat(style[`border${side}Width`]) > 0 &&
            style[`border${side}Style`] !== "none" &&
            color !== "transparent" &&
            !/, 0\)$|\/ 0\)$/.test(color)
        );
    }

    function isFrame(element: Element): boolean {
        const style = getComputedStyle(element);

        return hasLine(style, "Left") && hasLine(style, "Right");
    }

    function isInFrame(element: Element): boolean {
        for (let parent = element.parentElement; parent && parent !== column; parent = parent.parentElement) {
            if (isFrame(parent)) return true;
        }

        return false;
    }

    function isBox(element: Element): boolean {
        const style = getComputedStyle(element);
        const ground = style.backgroundColor;
        const hasGround = ground !== "transparent" && !/, 0\)$|\/ 0\)$/.test(ground);

        return (
            isFrame(element) ||
            (hasGround && (Number.parseFloat(style.borderTopLeftRadius) > 0 || style.maskImage !== "none"))
        );
    }

    /** What is really seen in the part: its words, its icons and the boxes of its controls, without marks in the margin. */
    function seenIn(part: Element): DOMRect[] {
        const seen: DOMRect[] = [];

        function look(element: Element): void {
            if (!isShown(element) || element.matches("[data-setting-changed], [data-resource-own], .sr-only")) return;

            const box = element.getBoundingClientRect();

            if (element.matches("svg, img, canvas, input:not([type=range]), textarea") || isBox(element)) {
                if (box.width > 0 && box.height > 0) seen.push(box);

                return;
            }

            for (const child of element.childNodes) {
                if (child instanceof Element) look(child);
                if (child.nodeType !== Node.TEXT_NODE || !child.textContent?.trim()) continue;

                const range = document.createRange();
                range.selectNodeContents(child);
                seen.push(...[...range.getClientRects()].filter((words) => words.width > 1));
            }
        }

        look(part);

        return seen;
    }

    // Every line runs from the one edge of the page to the other.
    for (const element of column.querySelectorAll("*")) {
        const box = element.getBoundingClientRect();

        if (box.width < LEAST_DIVIDER || !isShown(element) || isFrame(element) || isInFrame(element)) continue;

        const style = getComputedStyle(element);

        if (!hasLine(style, "Top") && !hasLine(style, "Bottom")) continue;

        if (Math.abs(box.left - edge.left) > SLACK || Math.abs(box.right - edge.right) > SLACK) {
            const from = Math.round(box.left - edge.left);
            const upTo = Math.round(edge.right - box.right);

            faults.push(
                `The line of ${nameOf(element)} starts ${from} px from the left edge and ends ${upTo} px from the right.`,
            );
        }
    }

    // Everything starts at the one left edge, and what stands at the end of an item ends at the one right edge.
    const parts = [...column.querySelectorAll("[data-settings-band], [data-data-table] tr, [role=tablist]")];

    for (const part of parts) {
        if (!isShown(part) || part.querySelector("[data-settings-band]")) continue;

        const seen = seenIn(part);

        if (seen.length === 0) continue;

        const starts = Math.min(...seen.map((box) => box.left));
        const ends = Math.max(...seen.map((box) => box.right));

        if (Math.abs(starts - left) > SLACK) {
            faults.push(`${nameOf(part)} starts ${Math.round(starts - edge.left)} px from the edge, not ${pad}.`);
        }

        if (ends > right + SLACK) {
            faults.push(`${nameOf(part)} ends ${Math.round(edge.right - ends)} px from the right edge, not ${pad}.`);
        }
    }

    for (const end of column.querySelectorAll<HTMLElement>("[data-settings-end]")) {
        const seen = seenIn(end);

        if (seen.length === 0) continue;

        const inkEnd = Math.max(...seen.map((box) => box.right));
        const isAtEdge = [inkEnd, end.getBoundingClientRect().right].some((at) => Math.abs(at - right) <= SLACK);

        if (!isAtEdge)
            faults.push(`The control of ${nameOf(end)} ends ${Math.round(edge.right - inkEnd)} px from the right.`);
    }

    // An item has the same room above its words as below them.
    for (const words of column.querySelectorAll<HTMLElement>("[data-settings-item] [data-settings-text]")) {
        const line = words.parentElement?.getBoundingClientRect();
        const end = words.parentElement?.querySelector("[data-settings-end]")?.getBoundingClientRect();
        const box = words.getBoundingClientRect();

        if (!line || !isShown(words) || (end && end.top >= box.bottom)) continue;

        const [above, below] = [box.top - line.top, line.bottom - box.bottom];

        if (Math.abs(above - below) > SLACK) {
            faults.push(`${nameOf(words)} has ${Math.round(above)} px above it and ${Math.round(below)} below.`);
        }
    }

    if (scroll.scrollWidth > scroll.clientWidth + SLACK) {
        faults.push(`The page is ${scroll.scrollWidth - scroll.clientWidth} px too wide for its place.`);
    }

    return faults;
}

/** Notes everything on a settings page that moves up or down by itself after it was first drawn; runs before the page. */
export function watchMoves(): void {
    const moved: string[] = [];

    Object.assign(window, { movedOnSettingsPage: moved });

    new PerformanceObserver((list) => {
        for (const entry of list.getEntries() as (PerformanceEntry & { sources?: LayoutShiftSource[] })[]) {
            for (const { node, previousRect, currentRect } of entry.sources ?? []) {
                const element = node instanceof Element ? node : node?.parentElement;

                if (!element?.closest("[data-settings-scroll]") || previousRect.height === 0) continue;
                if (Math.abs(previousRect.top - currentRect.top) <= 1) continue;

                const words = (element.textContent ?? "").replace(/\s+/g, " ").trim().slice(0, 40);

                moved.push(
                    `"${words}" moves from ${Math.round(previousRect.top)} to ${Math.round(currentRect.top)} px.`,
                );
            }
        }
    }).observe({ type: "layout-shift", buffered: true });
}

interface LayoutShiftSource {
    node?: Node | null;
    previousRect: DOMRectReadOnly;
    currentRect: DOMRectReadOnly;
}
