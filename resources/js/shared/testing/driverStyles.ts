import type { DriverLookData } from "@/generated/types/all";

// The looks the server declares for the two families every journal ships, as a test's page props carry them.
export const declaredStyles: DriverLookData[] = [
    {
        family: "claude-code",
        label: "Claude Code",
        aliases: ["claude", "claude-code-headless"],
        markUrl: "/images/drivers/claude-code.svg",
        markTone: "own",
        signInCode: "paste-back",
        models: ["haiku", "sonnet", "opus", "fable"],
        efforts: ["low", "medium", "high"],
        defaultEffort: "medium",
    },
    {
        family: "codex",
        label: "Codex",
        aliases: ["codex-headless"],
        markUrl: "/images/drivers/codex.svg",
        markTone: "current-color",
        signInCode: "outgoing",
        models: ["gpt-6-luna", "gpt-6.1-terra", "gpt-6.2-sol", "gpt-6.2-astra"],
        efforts: ["low", "medium", "high"],
        defaultEffort: "medium",
    },
];
