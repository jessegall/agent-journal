/** Whether Control, or Command on a Mac, is held with the key or the pointer. */
export function hasCommandKey(event: MouseEvent | KeyboardEvent): boolean {
    return event.ctrlKey || event.metaKey;
}
