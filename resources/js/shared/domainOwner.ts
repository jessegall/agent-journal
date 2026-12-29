/**
 * The domain a path belongs to: the folder under domain/, such as Core/Inboxes, the name of the package in vendor/,
 * such as TestExtension for journal/test-extension, or both for a domain of a package of several, such as
 * TestLibrary/Shelves.
 */
export function domainOwnerOf(path: string): string {
    const inPackage = /vendor\/[^/]+\/([^/]+)\/(?:domain\/([^/]+)\/)?resources\//.exec(
        path,
    );

    if (inPackage === null)
        return /domain\/(.+?)\/resources\//.exec(path)?.[1] ?? "";

    const packageName = inPackage[1]!.split("-").map(capitalized).join("");

    return inPackage[2] === undefined
        ? packageName
        : `${packageName}/${inPackage[2]}`;
}

function capitalized(word: string): string {
    return word.charAt(0).toUpperCase() + word.slice(1);
}
