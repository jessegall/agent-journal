import type { AddAccountDialog } from "@generated/types/agents";

/**
 * The words for what a starting sign-in waits for, or the ones given when it waits for nothing.
 */
export function loginWaitText(
    login: AddAccountDialog["logins"][number] | undefined,
    texts: { preparingText: string; dockerAwayText: string },
    otherwise: string,
): string {
    if (login?.waitsFor === "docker") return texts.dockerAwayText;

    return login?.waitsFor === "image" ? texts.preparingText : otherwise;
}
