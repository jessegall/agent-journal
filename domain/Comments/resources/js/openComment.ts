import { ref } from "vue";

/** The comment whose card is open over the text; one at a time on the whole page. */
export const openedKey = ref<string | null>(null);

/** The comments whose words stand in a text on the page now, in the order of each text. */
export const placedKeys = ref<string[]>([]);

/** The comment whose talk the address names, such as `#comment-01J…`; none without one. */
export function addressedKey(): string | null {
    return /^#comment-(\w+)$/.exec(window.location.hash)?.[1] ?? null;
}
