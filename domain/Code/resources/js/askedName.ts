/** A new name for one question, so its answer is told apart from the answers to earlier ones. */
export function newAskedName(prefix: string): string {
    return `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 10)}`;
}
