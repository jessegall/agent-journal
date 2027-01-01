import { inject, onBeforeUnmount, provide, watch, type ComputedRef, type InjectionKey, type Ref } from "vue";

const ROOMY_STEP: InjectionKey<Ref<boolean>> = Symbol("roomy step");

/**
 * Lets a step drawn inside the calling dialog ask for the widest dialog and the height of the window: the value is true
 * while one does.
 */
export function provideRoomyStep(isRoomy: Ref<boolean>): void {
    provide(ROOMY_STEP, isRoomy);
}

/**
 * Asks the dialog around the calling step for room while it is wanted; nothing happens outside such a dialog.
 */
export function useRoomyStep(isWanted: ComputedRef<boolean>): void {
    const isRoomy = inject(ROOMY_STEP, null);

    if (isRoomy === null) return;

    watch(isWanted, (wanted) => (isRoomy.value = wanted), { immediate: true });
    onBeforeUnmount(() => (isRoomy.value = false));
}
