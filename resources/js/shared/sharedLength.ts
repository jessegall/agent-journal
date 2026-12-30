/** How many items two lists begin with that are the same. */
export function sharedLength<T>(one: readonly T[], other: readonly T[]): number {
    const difference = one.findIndex((item, index) => item !== other[index]);

    return difference === -1 ? one.length : difference;
}
