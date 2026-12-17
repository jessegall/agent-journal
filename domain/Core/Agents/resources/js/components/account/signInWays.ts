import type { AddAccountDialogData } from "@generated/types/agents";

/**
 * The provider's way to sign in when it offers only one, so it needs no choosing; null when it offers several.
 */
export function onlyWayOf(dialog: AddAccountDialogData, provider: string): string | null {
    const ways = dialog.providers.find((choice) => choice.value === provider)?.signIns ?? [];

    return ways.length === 1 ? (ways[0]?.value ?? null) : null;
}
