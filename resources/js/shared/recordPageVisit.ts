import { computed, inject, provide, type ComputedRef, type InjectionKey } from "vue";

/** A page of the record open in a panel that the viewer asked for and that did not come yet. */
export type RecordPageVisit = {
    path: string;
    hasFailed: boolean;
};

export type RecordPageVisitState = {
    visit: ComputedRef<RecordPageVisit | null>;
    tryAgain: () => void;
};

const RECORD_PAGE_VISIT: InjectionKey<RecordPageVisitState> = Symbol("record-page-visit");

/** Gives the record open in a panel the page asked of it, so it keeps its header and only changes what is below. */
export function provideRecordPageVisit(state: RecordPageVisitState): void {
    provide(RECORD_PAGE_VISIT, state);
}

/** The page asked of the open record; none outside a panel. */
export function useRecordPageVisit(): RecordPageVisitState {
    return inject(RECORD_PAGE_VISIT, () => ({ visit: computed(() => null), tryAgain: () => undefined }), true);
}
