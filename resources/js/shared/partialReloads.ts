import { router } from "@inertiajs/vue3";
import type { ReloadOptions, VisitOptions } from "@inertiajs/core";

/**
 * Reads the props again and leaves the errors of a form on the page, unless the caller says otherwise.
 */
export function reloadProps(options: ReloadOptions): void {
    router.reload({ preserveErrors: true, ...options });
}

/**
 * Reads the named props of the page at another address in place of the present one, such as a filtered list, and leaves
 * the errors of a form on the page.
 */
export function readPropsAt(href: string, data: Record<string, string | undefined>, options: VisitOptions): void {
    router.get(href, data, { preserveErrors: true, preserveState: true, replace: true, ...options });
}
