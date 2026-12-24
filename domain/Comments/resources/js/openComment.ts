import { ref } from "vue";

/** The comment whose card is open over the text; one at a time on the whole page. */
export const openedKey = ref<string | null>(null);

/** The comments whose words stand in a text on the page now, in the order of each text. */
export const placedKeys = ref<string[]>([]);
