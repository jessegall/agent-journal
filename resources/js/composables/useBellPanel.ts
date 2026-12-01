import { ref, shallowRef } from 'vue';

/**
 * Whether the bell's list is open, shared by the bell and the controls that open it or return focus to it, such as
 * a toast summary's link; the bell registers how its button takes focus.
 */
const isOpen = ref(false);
const focusBell = shallowRef<() => void>(() => undefined);

export function useBellPanel() {
    return {
        isOpen,
        open: () => {
            isOpen.value = true;
        },
        focusBell: () => focusBell.value(),
        registerFocus: (focus: () => void) => {
            focusBell.value = focus;
        },
    };
}
