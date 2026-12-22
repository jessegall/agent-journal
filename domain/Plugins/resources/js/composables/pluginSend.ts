import { useForm } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";

/** Sends one change of a page of the plugins and keeps the page as it stands meanwhile. */
export function usePluginSend(): (href: string, values?: RequestPayload) => void {
    const form = useForm({});

    return (href, values = {}) => {
        form.transform(() => values).post(href, { preserveScroll: true, preserveState: true });
    };
}
