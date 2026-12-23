import { usePage } from "@inertiajs/vue3";
import type { ReloadOptions } from "@inertiajs/core";
import { computed, inject, provide, type ComputedRef, type InjectionKey } from "vue";
import { reloadProps } from "@shared/partialReloads";
import { useDialog } from "@shared/useDialog";

/**
 * The values of the page or the dialog a part stands in, and the way to read some of them again.
 */
export type HostValues = {
    values: ComputedRef<Record<string, unknown>>;
    reload: (options: ReloadOptions) => void;
};

const HOST_VALUES: InjectionKey<HostValues> = Symbol("hostValues");

/**
 * Gives the parts inside the open dialog its values in place of those of the page.
 */
export function provideDialogValues(): void {
    const { content, reload } = useDialog();

    provide(HOST_VALUES, { values: computed(() => content.value ?? {}), reload });
}

/**
 * The values of the dialog this part stands in, or of the page when it stands in none.
 */
export function useHostValues(): HostValues {
    const page = usePage();
    const pageValues = {
        values: computed(() => page.props),
        reload: reloadProps,
    };

    return inject(HOST_VALUES, pageValues);
}
