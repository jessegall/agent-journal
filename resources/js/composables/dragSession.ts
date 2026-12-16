import { onBeforeUnmount, onMounted, readonly, shallowRef } from "vue";

/** Where a drop would land: the name of the zone under the pointer, its element, and the place among its items. */
export type DropPosition<TZone extends string> = {
    zone: TZone;
    element: HTMLElement;
    index: number;
};

/** What is dragged now, where the pointer is, and where a drop would land; none over no zone. */
export type Drag<TItem, TZone extends string> = {
    item: TItem;
    x: number;
    y: number;
    over: DropPosition<TZone> | null;
};

type SessionOptions<TZone extends string> = {
    /** The selector of each zone an item can be dropped on. */
    zones: Record<TZone, string>;
    /** The selector of the items in a zone, between which a drop lands. */
    items: string;
    /** The selector of the handle that alone starts a drag by touch, so a finger elsewhere scrolls. */
    handle: string;
};

type DropHandler<TItem, TZone extends string> = (item: TItem, position: DropPosition<TZone>) => void;

const DRAG_DISTANCE = 5;

/**
 * One kind of dragging shared by the components of a page: any of them starts a drag with the pointer, and the ones that
 * listen are told where the item is dropped. Escape, or losing the pointer, ends it without a drop.
 */
export function createDragSession<TItem, TZone extends string>(options: SessionOptions<TZone>) {
    const drag = shallowRef<Drag<TItem, TZone> | null>(null);
    const handlers = new Set<DropHandler<TItem, TZone>>();
    const zoneNames = Object.keys(options.zones) as TZone[];

    let pending: { item: TItem; x: number; y: number } | null = null;

    function dropPositionAt(x: number, y: number): DropPosition<TZone> | null {
        const under = document.elementFromPoint(x, y);

        for (const zone of zoneNames) {
            const element = under?.closest<HTMLElement>(options.zones[zone]);

            if (element) return { zone, element, index: indexIn(element, y) };
        }

        return null;
    }

    function indexIn(zone: HTMLElement, y: number): number {
        const items = [...zone.querySelectorAll<HTMLElement>(options.items)];
        const index = items.findIndex((item) => {
            const box = item.getBoundingClientRect();

            return y < box.top + box.height / 2;
        });

        return index === -1 ? items.length : index;
    }

    function move(event: PointerEvent): void {
        if (pending === null) return;

        const distance = Math.hypot(event.clientX - pending.x, event.clientY - pending.y);

        if (drag.value === null && distance < DRAG_DISTANCE) return;

        event.preventDefault();
        document.body.classList.add("select-none");

        const { clientX: x, clientY: y } = event;

        drag.value = { item: pending.item, x, y, over: dropPositionAt(x, y) };
    }

    function drop(): void {
        const ended = drag.value;

        end();

        if (ended === null) return;

        skipNextClick();

        if (ended.over !== null) handlers.forEach((handle) => handle(ended.item, ended.over!));
    }

    function cancelOnEscape(event: KeyboardEvent): void {
        if (event.key !== "Escape" || drag.value === null) return;

        event.stopPropagation();
        skipNextClick();
        end();
    }

    function end(): void {
        pending = null;
        drag.value = null;
        document.body.classList.remove("select-none");
        window.removeEventListener("pointermove", move);
        window.removeEventListener("pointerup", drop);
        window.removeEventListener("pointercancel", end);
        window.removeEventListener("blur", end);
        window.removeEventListener("keydown", cancelOnEscape, true);
        window.removeEventListener("dragstart", preventNative);
    }

    function start(event: PointerEvent, item: TItem): void {
        const target = event.target as HTMLElement;
        const isOnHandle = target.closest(options.handle) !== null;

        if (event.button > 0 || (event.pointerType === "touch" && !isOnHandle)) return;

        pending = { item, x: event.clientX, y: event.clientY };
        window.addEventListener("pointermove", move);
        window.addEventListener("pointerup", drop);
        window.addEventListener("pointercancel", end);
        window.addEventListener("blur", end);
        window.addEventListener("keydown", cancelOnEscape, true);
        window.addEventListener("dragstart", preventNative);
    }

    return {
        drag: readonly(drag),
        start,

        /** Notifies the component where each item is dropped, while it is on the page. */
        onDrop(handler: DropHandler<TItem, TZone>): void {
            onMounted(() => handlers.add(handler));
            onBeforeUnmount(() => handlers.delete(handler));
        },
    };
}

/** The browser's own drag of a link would take the pointer away. */
function preventNative(event: Event): void {
    event.preventDefault();
}

/** The click that follows a drop would open what was dragged. */
function skipNextClick(): void {
    const skip = (event: MouseEvent): void => {
        event.preventDefault();
        event.stopPropagation();
    };

    window.addEventListener("click", skip, { capture: true, once: true });
    setTimeout(() => window.removeEventListener("click", skip, { capture: true }));
}
