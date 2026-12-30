// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { IntegrationChangeCardData } from "@generated/types/integrations";
import { hosted } from "@shared/testing/pageActionHost";

const visit = vi.fn();
const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    useForm: (values: { reason: string }) => {
        const form = reactive({
            ...values,
            errors: {},
            processing: false,
            post: (href: string) => post(href, form.reason),
        });

        return form;
    },
    usePage: () => ({ props: { shell } }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined },
}));

const { default: ChangeCardBody } = await import("./ChangeCardBody.vue");

const action = (label: string) => ({
    label,
    href: `/actions/${label}`,
    method: "post",
    options: [],
    only: [],
    dialog: null,
    confirm: null,
    disabledReason: null,
    isDownload: false,
});

const decision = {
    request: { key: "change.1#request", code: "POST /issues" },
    output: null,
    outputLabel: "Answer",
    allow: action("allow"),
    refuse: action("refuse"),
    askedLine: "Ada wants to send this",
};

const cardWith = (changed: object) =>
    ({ decision: { ...decision, ...changed } }) as unknown as IntegrationChangeCardData;

describe("ChangeCardBody", () => {
    it("shows what is sent and who wants to send it, and decides through the page", async () => {
        const shown = mount(hosted(ChangeCardBody), { props: { card: cardWith({}) } });

        expect(shown.get("[data-change-request]").text()).toBe("POST /issues");
        expect(shown.text()).toContain("Ada wants to send this");

        await shown.get("[data-change-allow]").trigger("click");
        await flushPromises();

        expect(visit.mock.calls[0][0]).toBe("/actions/allow");
    });

    it("sends the reason typed for a refusal with it", async () => {
        const shown = mount(hosted(ChangeCardBody), { props: { card: cardWith({}) } });

        await shown.get("textarea").setValue("Not yet");
        await shown.get("[data-change-refuse]").trigger("click");

        expect(post).toHaveBeenCalledWith("/actions/refuse", "Not yet");
    });

    it("shows what the service gave back once it was sent, without buttons", () => {
        const output = { key: "change.1#output", code: "201 Created" };
        const card = cardWith({ allow: null, refuse: null, output });
        const shown = mount(hosted(ChangeCardBody), { props: { card } });

        expect(shown.get("[data-change-output]").text()).toBe("201 Created");
        expect(shown.find("button").exists()).toBe(false);
        expect(shown.text()).not.toContain("Ada wants");
    });
});
