import { onBeforeUnmount, onMounted, ref, type Ref } from "vue";

/** A screen where the bar of a page has room for one name: a phone, or a narrow window. */
export const PHONE_BAR = "(max-width: 760px)";

/**
 * Whether the screen matches the media query now, following it as the screen turns or resizes.
 */
export function useMediaMatch(query: string): Ref<boolean> {
    const matches = ref(false);
    let list: MediaQueryList | null = null;

    const follow = (event: MediaQueryListEvent): void => {
        matches.value = event.matches;
    };

    onMounted(() => {
        list = window.matchMedia(query);
        matches.value = list.matches;
        list.addEventListener("change", follow);
    });

    onBeforeUnmount(() => list?.removeEventListener("change", follow));

    return matches;
}
