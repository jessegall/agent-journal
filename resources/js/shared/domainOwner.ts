/** The domain folder a path under domain/ names, such as Core/Inboxes. */
export function domainOwnerOf(path: string): string {
    const found = /domain\/(.+?)\/resources\//.exec(path);

    return found?.[1] ?? "";
}
