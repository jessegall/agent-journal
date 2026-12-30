/** Watches the sizes of an element and of each child it has now. */
export function observeWithChildren(observer: ResizeObserver, element: HTMLElement): void {
    observer.observe(element);

    for (const child of element.children) observer.observe(child);
}
