import { computed, inject, provide, type ComputedRef, type InjectionKey } from "vue";

/** Whether a setup step's form is being sent, what its way on says meanwhile, and whether it can be sent now. */
export type SetupSubmission = { isPending: boolean; pendingLabel?: string; isDisabled: boolean };

const IDLE: SetupSubmission = { isPending: false, isDisabled: false };

const submissionKey: InjectionKey<() => SetupSubmission> = Symbol("setupSubmission");

/** Gives the buttons of the setup step below the state of its form. */
export function provideSetupSubmission(read: () => SetupSubmission): void {
    provide(submissionKey, read);
}

/** The state of the form of the setup step around; idle where nothing gives one. */
export function useSetupSubmission(): ComputedRef<SetupSubmission> {
    const read = inject(submissionKey, () => IDLE);

    return computed(read);
}
