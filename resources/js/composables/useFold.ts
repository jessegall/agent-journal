import { ref, useId, type Ref } from "vue";

/** A piece of a page that folds: whether it is open, and the id its button names it by. */
export type Fold = {
    isOpen: Ref<boolean>;
    contentId: string;
    toggle: () => void;
};

/**
 * Keeps whether a piece of a page is open, folded away at first.
 */
export function useFold(): Fold {
    const isOpen = ref(false);

    return { isOpen, contentId: useId(), toggle: () => (isOpen.value = !isOpen.value) };
}
