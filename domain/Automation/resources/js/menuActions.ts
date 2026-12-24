import type { AutomateMessageMenuActionData } from "@generated/types/automation";
import { spokenDraft } from "./components/chat/automationDraft";
import { startDraft } from "./openAutomation";

/** Starts a draft of an automation that waits for the words of a message. */
function automate(action: AutomateMessageMenuActionData): void {
    const fields = spokenDraft(action.phrase, action.speakerId);

    if (fields !== null) startDraft(action, fields);
}

export default {
    "automation.automate-message": { execute: automate },
};
