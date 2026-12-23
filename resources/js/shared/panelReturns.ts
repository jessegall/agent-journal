import { keepStoredJson, readStoredJson } from "@shared/browserStorage";

const STORAGE_KEY = "panel-returns";
const KEPT = 50;

/** Where the viewer came from, by the path of the page they opened in the panel. */
type Returns = Record<string, string>;

/**
 * Keeps for this browser tab from which address a page of the panel was opened, so Back leads there. A page already on the
 * way back from there keeps its own way, so Back never goes round in a circle.
 */
export function keepReturn(path: string, from: string): void {
    const returns = storedReturns();

    if (isOnWayBack(returns, path, from)) return;

    const { [path]: _, ...others } = returns;
    const kept = Object.entries(others).slice(1 - KEPT);

    keepStoredJson("session", STORAGE_KEY, { ...Object.fromEntries(kept), [path]: from });
}

/** The address the page of the panel was opened from; none for one that was opened by its address. */
export function returnFrom(path: string): string | undefined {
    return storedReturns()[path];
}

function isOnWayBack(returns: Returns, path: string, from: string): boolean {
    const passed = new Set<string>();

    for (let at: string | undefined = pathOf(from); at !== undefined && !passed.has(at); ) {
        if (at === path) return true;

        passed.add(at);
        at = returns[at] === undefined ? undefined : pathOf(returns[at]);
    }

    return false;
}

function storedReturns(): Returns {
    return readStoredJson("session", STORAGE_KEY, (decoded) => decoded as Returns | null) ?? {};
}

function pathOf(href: string): string {
    return new URL(href, window.location.origin).pathname;
}
