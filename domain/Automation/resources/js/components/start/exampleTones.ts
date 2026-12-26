import type { AutomationExampleData } from "@generated/types/automation";

/** The colour of the icon of an example, by its tone. */
export const TONE_CLASSES: Record<AutomationExampleData["tone"], string> = {
    red: "text-danger-text",
    orange: "text-sx-key",
    yellow: "text-tone-warn",
    blue: "text-tone-work",
    cyan: "text-tone-commit",
    violet: "text-sx-lit",
    teal: "text-tone-started-agent",
    green: "text-tone-good",
};
