import type { DriverChoiceData } from "@/types/generated";

// The drivers the server declares, as a test's page props carry them.
export const declaredLooks: DriverChoiceData[] = [
    {
        key: "claude",
        label: "Claude Code",
        loginLabel: "Setup token from claude setup-token",
        markUrl: "/images/drivers/claude-code.svg",
        markTone: "own",
    },
    {
        key: "codex",
        label: "Codex",
        loginLabel: "OpenAI API key",
        markUrl: "/images/drivers/codex.svg",
        markTone: "current-color",
    },
];
