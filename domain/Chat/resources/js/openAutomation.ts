import { router } from "@inertiajs/vue3";
import { ref, type InjectionKey } from "vue";
import type { AutomationDraft } from "./components/automation/automationDraft";

/** The automation whose row is open in the card of a chat; one at a time, also when a line in the conversation opens it. */
export const openAutomationId = ref<string | null>(null);

/** A draft waiting for the card of its chat to open. */
export const pendingAutomationDraft = ref<{ place: string; draft: AutomationDraft } | null>(null);

/** Opens a draft from a message mounted in a conversation that offers automation drafts. */
export const automationFromMessage: InjectionKey<(phrase: string, actorId: string) => void> = Symbol("automationFromMessage");

/** Opens the registered card without changing the conversation or submitting a rule. */
export function showAutomationDraft(chatId: string, href: string, draft: AutomationDraft): void {
    pendingAutomationDraft.value = { place: `inbox:${chatId}`, draft };
    router.visit(href, { preserveScroll: true, preserveState: true });
}
