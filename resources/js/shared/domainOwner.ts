/**
 * The domain a path belongs to: the folder under domain/, such as Core/Inboxes, or the name of the package in vendor/,
 * such as TestExtension for journal/test-extension.
 */
export function domainOwnerOf(path: string): string {
    const domain = /domain\/(.+?)\/resources\//.exec(path)?.[1];
    const packageName = /vendor\/[^/]+\/([^/]+)\/resources\//.exec(path)?.[1] ?? "";

    return domain ?? packageName.split("-").map(capitalized).join("");
}

function capitalized(word: string): string {
    return word.charAt(0).toUpperCase() + word.slice(1);
}
