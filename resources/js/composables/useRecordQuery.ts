import type { ReloadOptions } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import { inject, provide } from "vue";
import type { InjectionKey } from "vue";

export type RecordQueryOptions = Omit<ReloadOptions, "data">;

type RecordQuery = (values: Record<string, string>, options?: RecordQueryOptions) => void;

const RECORD_QUERY: InjectionKey<RecordQuery> = Symbol("journal.record-query");
const RECORD_PROPS: InjectionKey<string[]> = Symbol("journal.record-props");

/**
 * Asks a record's view for another part of it, such as a tab or an older page of its logs: the page is read again
 * with those values merged into its query, only the props the page that shows the record names when it names some.
 */
export function useRecordQuery(): RecordQuery {
    return inject(RECORD_QUERY, (values, options = {}) =>
        router.reload({ data: values, preserveErrors: true, ...options }),
    );
}

/**
 * The props a record's view is shown in on this page, which a change it posts reads again; none reads the whole page.
 */
export function useRecordProps(): string[] {
    return inject(RECORD_PROPS, []);
}

/**
 * Names the props the record views under this component are shown in, which their changes read again.
 */
export function provideRecordProps(only: string[]): void {
    provide(RECORD_PROPS, only);
}

/**
 * Names the props a record's view reloads on this page, such as the reader beside a list. With an address, every
 * part asked for is read from the address of the part shown now, such as a task's open tab.
 */
export function provideRecordQuery(only: string[], address?: () => string): void {
    provideRecordProps(only);

    if (address === undefined) {
        provide(RECORD_QUERY, (values, options = {}) =>
            router.reload({ data: values, only, preserveErrors: true, ...options }),
        );

        return;
    }

    provide(RECORD_QUERY, (values, options = {}) =>
        router.visit(address(), {
            data: values,
            only,
            preserveState: true,
            preserveScroll: true,
            replace: true,
            preserveErrors: true,
            ...options,
        }),
    );
}
