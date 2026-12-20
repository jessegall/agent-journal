/** The first letters of the first two words of a name, as an avatar shows them. */
export function initialsOf(name: string): string {
    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word.charAt(0))
        .join("")
        .toUpperCase();
}
