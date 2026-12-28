// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { PageActionData } from "@generated/types/core";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell }, url: "/profiles/1" }),
    router: { visit, on: () => () => undefined, reload: () => undefined },
}));

const { default: ProfileDanger } = await import("./ProfileDanger.vue");

const DELETE = {
    label: "Delete",
    href: "/actions/DeleteProfileCommand/1",
    method: "post",
    dialog: null,
    confirm: "Delete Worker?",
    isDangerous: true,
    only: [],
} as unknown as PageActionData;

describe("the delete of a profile", () => {
    it("asks in the dialog every record has, and deletes only once that is confirmed", async () => {
        const view = mount(hosted(ProfileDanger), {
            props: { action: DELETE },
            global: { stubs: { teleport: true } },
        });

        await view.get("[data-profile-delete]").trigger("click");

        expect(visit).not.toHaveBeenCalled();
        expect(view.text()).toContain("Delete Worker?");

        await view.get("[data-action-confirm]").trigger("click");

        expect(visit).toHaveBeenCalledExactlyOnceWith(DELETE.href, expect.objectContaining({ method: "post" }));
    });
});
