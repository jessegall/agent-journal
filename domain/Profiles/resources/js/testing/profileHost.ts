import { mount, type VueWrapper } from "@vue/test-utils";
import { defineComponent, h, type Component, type Ref } from "vue";
import type { SaveStatus } from "@shared/savedChange";
import { provideProfileSaves } from "../composables/profileSaves";

/** Where a hosted part's changes go. */
export const UPDATE_HREF = "/profiles/01profile";

/** A part of a profile's page mounted inside the page's saves, with how the page's latest save went. */
export function mountInProfile(
    part: Component,
    props: Record<string, unknown> = {},
    slots: Record<string, unknown> = {},
): { view: VueWrapper; latest: Ref<SaveStatus> } {
    let latest!: Ref<SaveStatus>;

    const host = defineComponent({
        setup() {
            latest = provideProfileSaves(() => UPDATE_HREF);

            return () => h(part, props, slots);
        },
    });

    return { view: mount(host, { attachTo: document.body }), latest };
}
