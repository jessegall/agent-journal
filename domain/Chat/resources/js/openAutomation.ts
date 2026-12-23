import { ref } from "vue";

/** The automation whose row is open in the card of a chat; one at a time, also when a line in the conversation opens it. */
export const openAutomationId = ref<string | null>(null);
