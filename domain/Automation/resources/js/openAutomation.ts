import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import type { AutomationOfferData } from "@generated/types/automation";
import type { DraftFields } from "./composables/draftFields";
import { today, viewerZone } from "./timeZones";

/** The automation whose row is open in the card of a chat; one at a time, also when a line in the conversation opens it. */
export const openAutomationId = ref<string | null>(null);

/** Where a new automation stands, and the address that starts a draft of it. */
export type NewAutomationPlace = Pick<AutomationOfferData, "place" | "createHref">;

/** Opens the automations beside the chat, over what it shows. */
export function openPanel(panelHref: string): void {
    router.visit(panelHref, { preserveScroll: true, preserveState: true });
}

/** Starts a draft with what is known of it, and opens its page. */
export function startDraft({ place, createHref }: NewAutomationPlace, fields: DraftFields = freshFields()): void {
    router.post(createHref, { place, fields }, { preserveScroll: true, preserveState: true });
}

/** Starts a draft that is filled in from an example, and opens its page. */
export function startExample({ place, createHref }: NewAutomationPlace, example: string): void {
    const fields = { trigger: { timezone: viewerZone() } };

    router.post(createHref, { place, example, fields }, { preserveScroll: true, preserveState: true });
}

/** What an empty draft starts with: a message every morning. */
function freshFields(): DraftFields {
    const timezone = viewerZone();

    return {
        trigger: { type: "time", localTime: `${today(timezone)}T09:00`, timezone, repeat: { type: "every_day" } },
        action: { key: "chat.send_message" },
    };
}
