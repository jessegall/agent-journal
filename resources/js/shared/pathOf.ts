/** The path of an address, without its query and what stands after the #. */
export function pathOf(href: string): string {
    return new URL(href, window.location.origin).pathname;
}
