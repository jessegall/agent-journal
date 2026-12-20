/** The popovers that are open, the newest last: Escape closes only the newest. */
class OpenPopoverStack {
    private readonly tokens = new Set<symbol>();

    /** Puts the popover on top. */
    add(token: symbol): void {
        this.tokens.delete(token);
        this.tokens.add(token);
    }

    /** Takes the popover out; nothing happens when it was not open. */
    remove(token: symbol): void {
        this.tokens.delete(token);
    }

    /** Whether the popover opened last of all. */
    isTopmost(token: symbol): boolean {
        return [...this.tokens].at(-1) === token;
    }
}

export const openPopovers = new OpenPopoverStack();
