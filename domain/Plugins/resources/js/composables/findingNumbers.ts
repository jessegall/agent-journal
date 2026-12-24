/** A count with its thousands apart, such as 6,804. */
export function numberText(count: number): string {
    return count.toLocaleString("en-US");
}

/** Which part of the total a count is, in whole percents; one below a whole percent is named so. */
export function shareText(count: number, total: number): string {
    if (total === 0) return "";

    const share = (count / total) * 100;

    return share < 1 ? "<1%" : `${Math.round(share)}%`;
}

/** How wide the bar of a count is beside the longest one, in percents. */
export function barWidth(count: number, longest: number): string {
    return `${longest === 0 ? 0 : (count / longest) * 100}%`;
}

/** The folder of a path with the slash at its end, and the name of the file. */
export function splitPath(path: string): { folder: string; name: string } {
    const at = path.lastIndexOf("/") + 1;

    return { folder: path.slice(0, at), name: path.slice(at) };
}
