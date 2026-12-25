const APPLE = /Macintosh|iPhone|iPad/;

/** How a key or a shortcut is called on this computer: one of Apple has Command where another has Ctrl. */
export function keyLabel(keys: string): string {
    return APPLE.test(navigator.userAgent) ? keys.replace("Ctrl", "⌘") : keys;
}
