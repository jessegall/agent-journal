import { computed, inject, provide, type ComputedRef, type InjectionKey, type Ref } from "vue";

type StepFooter = {
    element: Ref<HTMLElement | null>;
    shownStep: Readonly<Ref<string>>;
};

const STEP_FOOTER: InjectionKey<StepFooter> = Symbol("step footer");

/**
 * Lets each step drawn inside the calling dialog put its buttons in the dialog's one footer.
 */
export function provideStepFooter(element: Ref<HTMLElement | null>, shownStep: Readonly<Ref<string>>): void {
    provide(STEP_FOOTER, { element, shownStep });
}

/**
 * The footer the calling step puts its buttons in; none on a page, where they stand below the step. A step that fades
 * out gives the footer to the next one at once.
 */
export function useStepFooter(): {
    isInDialog: boolean;
    element: ComputedRef<HTMLElement | null>;
    isShown: ComputedRef<boolean>;
} {
    const footer = inject(STEP_FOOTER, null);
    const stepOfButtons = footer?.shownStep.value;

    return {
        isInDialog: footer !== null,
        element: computed(() => footer?.element.value ?? null),
        isShown: computed(
            () => footer === null || (footer.element.value !== null && footer.shownStep.value === stepOfButtons),
        ),
    };
}
