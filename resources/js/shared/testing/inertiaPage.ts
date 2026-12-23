import { reactive } from "vue";
import { vi } from "vitest";
import type { ReloadOptions } from "@inertiajs/core";
import { shell } from "@shared/testing/shellTesting";

/** The page a component under test stands on; a test fills in the props it reads. */
export const testPage = reactive({
    component: "test/Page",
    url: "/",
    props: { errors: {}, shell } as Record<string, unknown>,
    flash: {} as Record<string, unknown>,
});

/** Every reload the component asked for, newest last. */
export const reloads: ReloadOptions[] = [];

/** Every visit and post the component made, newest last. */
export const visits: { href: unknown; options: Record<string, unknown> }[] = [];

/**
 * Stands in for Inertia: the page above, and a router that only keeps what it was asked.
 */
export async function standInInertia(changes: object = {}): Promise<object> {
    const keep = (href: unknown, options: Record<string, unknown> = {}) => visits.push({ href, options });

    return {
        ...(await vi.importActual<object>("@inertiajs/vue3")),
        usePage: () => testPage,
        Link: { props: ["href"], template: "<a :href='typeof href === `string` ? href : href?.url'><slot /></a>" },
        router: {
            on: () => () => undefined,
            reload: (options: ReloadOptions = {}) => reloads.push(options),
            visit: keep,
            get: keep,
            post: (href: unknown, data: unknown, options: Record<string, unknown> = {}) =>
                keep(href, { data, ...options }),
            replaceProp: vi.fn(),
            push: vi.fn(),
            replace: vi.fn(),
        },
        ...changes,
    };
}

/**
 * Forgets what the page showed and was asked, for the next test.
 */
export function resetInertiaPage(): void {
    testPage.url = "/";
    testPage.props = { errors: {}, shell };
    testPage.flash = {};
    reloads.length = 0;
    visits.length = 0;
}
