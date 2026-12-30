/** The element and each one around it, up to and without the list it stands in. */
export function* partsBelow(start: Element | null, list: HTMLElement): Generator<HTMLElement> {
    let part = start;

    while (part !== null && part !== list) {
        yield part as HTMLElement;

        part = part.parentElement;
    }
}
