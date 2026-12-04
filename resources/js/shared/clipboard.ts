export type CopyResult = "copied" | "refused";

export async function copyText(text: string): Promise<CopyResult> {
    try {
        await navigator.clipboard.writeText(text);

        return "copied";
    } catch {
        return "refused";
    }
}
