import type { AutomateMessageMenuActionData } from "@generated/types/automation";
import { saidDraft } from "./components/chat/automationDraft";
import { openDraft } from "./openAutomation";

/** Opens a new automation that waits for the words of a message. */
function automate(action: AutomateMessageMenuActionData): void {
    const draft = saidDraft(action.phrase, action.speakerId);

    if (draft !== null) openDraft(action, draft);
}

export default {
    "automation.automate-message": { execute: automate },
};
