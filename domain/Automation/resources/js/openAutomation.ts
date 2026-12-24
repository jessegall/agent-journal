import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import type { AutomationOfferData } from "@generated/types/automation";
import type { AutomationDraft } from "./components/chat/automationDraft";

/** The automation whose row is open in the card of a chat; one at a time, also when a line in the conversation opens it. */
export const openAutomationId = ref<string | null>(null);

/** A draft waiting for the card of its chat to open. */
export const pendingAutomationDraft = ref<{ place: string; draft: AutomationDraft } | null>(null);

/** Opens the automations beside the chat, over what it shows. */
export function openPanel(panelHref: string): void {
    router.visit(panelHref, { preserveScroll: true, preserveState: true });
}

/** Opens the automations beside the chat with the form for a new one, which starts from the draft. */
export function openDraft(
    { place, panelHref }: Pick<AutomationOfferData, "place" | "panelHref">,
    draft: AutomationDraft,
): void {
    pendingAutomationDraft.value = { place, draft };
    openPanel(panelHref);
}
