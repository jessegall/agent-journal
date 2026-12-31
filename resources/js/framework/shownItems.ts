import { usePage } from "@inertiajs/vue3";
import type { Page } from "@inertiajs/core";
import { toRaw } from "vue";
import type { NextVisit, RouterCall, RouterMiddleware } from "./routerMiddleware";

/** The header with the digests of the items the browser shows in the values it asks for. */
export const SHOWN_ITEMS_HEADER = "Journal-Shown-Items";

/** The field that holds the digest of an item the server left out. */
const LEFT_OUT = "$shown";

/** The fewest bytes an item takes to be left out; a smaller one costs less than its digest. */
const MINIMUM_BYTES = 64;

/** The most items one request names, so its header stays small; the others come whole. */
const MOST_ITEMS = 300;

const utf8 = new TextEncoder();

/** The tables of the checksums CRC-32 and CRC-32C. */
const CHECKSUMS = [checksumTable(0xedb88320), checksumTable(0x82f63b78)];

/** The items shown, by their digest. */
type ShownItems = Map<string, object>;

/**
 * Names the items the page shows in the lists it reads again. The server leaves those that are the same out of its
 * answer, and the page's own items go back in their places before Inertia takes it, so no component sees a difference.
 */
export class ShownItemsMiddleware implements RouterMiddleware {
    visit(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;
        const names = options.only ?? [];
        const shown = itemsIn(names.map((name) => valueAt(toRaw(usePage().props), name)));

        if (shown.size === 0) return next(call);

        next({
            href,
            options: {
                ...options,
                headers: { ...options.headers, [SHOWN_ITEMS_HEADER]: [...shown.keys()].join(",") },
                onBeforeUpdate: (page) => {
                    names.forEach((name) => putBack(page, name, shown));
                    options.onBeforeUpdate?.(page);
                },
            },
        });
    }
}

/** The digest of the text of an item: two checksums, as the server takes it. */
export function digestOf(text: string): string {
    const bytes = utf8.encode(text);

    return CHECKSUMS.map((table) => checksumOf(bytes, table).toString(16).padStart(8, "0")).join("");
}

function checksumOf(bytes: Uint8Array, table: Uint32Array): number {
    const sum = bytes.reduce((sofar, byte) => (sofar >>> 8) ^ table[(sofar ^ byte) & 0xff]!, 0xffffffff);

    return (sum ^ 0xffffffff) >>> 0;
}

function checksumTable(polynomial: number): Uint32Array {
    return Uint32Array.from({ length: 256 }, (_, byte) => {
        let sum = byte;

        for (let bit = 0; bit < 8; bit++) sum = sum & 1 ? (sum >>> 1) ^ polynomial : sum >>> 1;

        return sum;
    });
}

/** The items of every list in the values, those of the outer lists first. */
function itemsIn(values: unknown[]): ShownItems {
    const items: ShownItems = new Map();
    const waiting = [...values];

    // The list grows while it is walked, so the lists inside an item come after the item itself.
    for (const value of waiting) {
        if (!isObject(value)) continue;
        if (items.size >= MOST_ITEMS) break;
        if (Array.isArray(value)) addItems(items, value);

        waiting.push(...Object.values(value));
    }

    return items;
}

function addItems(items: ShownItems, list: unknown[]): void {
    for (const item of list) {
        if (!isObject(item) || Array.isArray(item) || items.size >= MOST_ITEMS) continue;

        const text = JSON.stringify(item);

        if (text.length >= MINIMUM_BYTES) items.set(digestOf(text), item);
    }
}

function putBack(page: Page, name: string, shown: ShownItems): void {
    const path = name.split(".");
    const last = path.pop()!;
    const holder = path.length === 0 ? page.props : valueAt(page.props, path.join("."));

    if (isObject(holder) && last in holder) holder[last] = restored(holder[last], shown);
}

/** The value with every item that was left out in its place again. */
function restored(value: unknown, shown: ShownItems): unknown {
    if (Array.isArray(value)) return value.map((item) => shownItem(item, shown) ?? restored(item, shown));

    if (isObject(value)) {
        for (const [name, part] of Object.entries(value)) {
            if (isObject(part)) value[name] = restored(part, shown);
        }
    }

    return value;
}

function shownItem(item: unknown, shown: ShownItems): object | undefined {
    const digest = isObject(item) ? item[LEFT_OUT] : undefined;

    return typeof digest === "string" ? shown.get(digest) : undefined;
}

/** The value at a name such as openConversations.c1.entries; nothing when the page holds none. */
function valueAt(props: unknown, name: string): unknown {
    return name.split(".").reduce<unknown>((value, key) => (isObject(value) ? value[key] : undefined), props);
}

function isObject(value: unknown): value is Record<string, unknown> {
    return typeof value === "object" && value !== null;
}
