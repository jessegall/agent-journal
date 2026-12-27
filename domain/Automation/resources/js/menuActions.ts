import type { AutomateMessageMenuActionData } from "@generated/types/automation";
import { startDraft } from "./openAutomation";

/** Starts a draft of an automation that waits for the words of a message. */
function automate(action: AutomateMessageMenuActionData): void {
    startDraft(action, action.fields);
}

export default {
    "automation.automate-message": { execute: automate },
};
