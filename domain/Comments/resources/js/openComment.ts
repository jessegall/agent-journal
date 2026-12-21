import { ref } from "vue";

/** The comment whose card is open over the text; one at a time on the whole page. */
export const openedKey = ref<string | null>(null);

/** The comments whose words stand in the text now, in the order of the text. */
export const placedKeys = ref<string[]>([]);
