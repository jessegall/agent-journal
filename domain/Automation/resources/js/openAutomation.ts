import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import type { AutomationOfferData } from "@generated/types/automation";
import type { DraftFields } from "./composables/draftFields";
import { today, viewerZone } from "./timeZones";

/** The automation whose row is open in the card of a chat; one at a time, also when a line in the conversation opens it. */
export const openAutomationId = ref<string | null>(null);

/** Where a new automation stands, and the address that starts a draft of it. */
export type NewAutomationPlace = Pick<AutomationOfferData, "place" | "createHref">;

/** What a draft starts with: the fields that are known, and the sentence or the example it was made from. */
type DraftStart = { place: string; fields: DraftFields; sentence?: string; example?: string };

/** Opens the automations beside the chat, over what it shows. */
export function openPanel(panelHref: string): void {
    router.visit(panelHref, { preserveScroll: true, preserveState: true });
}

/** Posts a new draft, and goes to its page. */
function postDraft(createHref: string, draft: DraftStart): void {
    router.post(createHref, draft, { preserveScroll: true, preserveState: true });
}

/** Starts a draft with what is known of it, and opens its page. */
export function startDraft({ place, createHref }: NewAutomationPlace, fields: DraftFields = freshFields()): void {
    postDraft(createHref, { place, fields });
}

/** Starts a draft of the automation a sentence asks for, and opens its page. */
export function startAsked(place: NewAutomationPlace, sentence: string): void {
    startFrom(place, { sentence });
}

/** Starts a draft that is filled in from an example, and opens its page. */
export function startExample(place: NewAutomationPlace, example: string): void {
    startFrom(place, { example });
}

/** Starts a draft from words, in the time zone of the viewer. */
function startFrom({ place, createHref }: NewAutomationPlace, words: { sentence: string } | { example: string }): void {
    postDraft(createHref, { place, ...words, fields: { trigger: { timezone: viewerZone() } } });
}

/** What an empty draft starts with: a message every morning. */
function freshFields(): DraftFields {
    const timezone = viewerZone();

    return {
        trigger: { type: "time", localTime: `${today(timezone)}T09:00`, timezone, repeat: { type: "every_day" } },
        action: { key: "chat.send_message" },
    };
}
