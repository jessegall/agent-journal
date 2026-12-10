const drafts = new Map<string, string>();

export function keep(key: string, text: string): void {
    drafts.set(key, text);
}
