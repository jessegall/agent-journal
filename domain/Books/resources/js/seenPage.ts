import { ref } from "vue";

/**
 * The address of the page that stood in its book when the reader opened it. When somebody deletes it meanwhile it stays in
 * sight. Leaving the page forgets it, so a deleted page that is opened later is gone.
 */
export const seenPage = ref<string | null>(null);
