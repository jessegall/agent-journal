// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const post = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, string>) => ({ ...data, errors: {}, processing: false, post }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit, on: () => () => undefined },
    usePage: () => ({ props: {}, url: "/" }),
}));

const { default: UpdateButton } = await import("./UpdateButton.vue");

const update = { label: "Update", url: "/actions/update" };

describe("UpdateButton", () => {
    it("opens the version of the look it asked for", async () => {
        const button = mount(UpdateButton, { props: { update, extensionFetch: null } });

        await button.get("button").trigger("click");

        const asked = post.mock.calls[0];
        const found = { state: "found" as const, href: "/version", asked: "another press" };

        expect(asked?.[0]).toBe("/actions/update");

        await button.setProps({ extensionFetch: found as never });

        expect(visit).not.toHaveBeenCalled();
    });
});
