// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick, reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";

const post = vi.fn();
const forms: { errors: Record<string, string>; processing: boolean }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { on: () => () => undefined },
    useForm: (values: object) => {
        const form = reactive({
            ...values,
            errors: {} as Record<string, string>,
            processing: false,
            wasSuccessful: false,
            cancel: vi.fn(),
            clearErrors: () => {
                form.errors = {};

                return form;
            },
            post: (href: string) => {
                form.processing = true;

                post(href);
            },
        });

        forms.push(form);

        return form;
    },
    usePage: () => ({ props: {} }),
}));

const { default: ProposalReadingForm } = await import("./ProposalReadingForm.vue");

const readingForm = {
    address: "https://parcel.example/mcp",
    status: "Reading parcel.example",
    readHref: "/read",
    refuseHref: "/refuse",
};

describe("ProposalReadingForm", () => {
    beforeEach(() => {
        post.mockClear();
        forms.length = 0;
    });

    it("reads the address at once and says why when that failed, to try it again", async () => {
        const shown = mount(ProposalReadingForm, { props: { readingForm } });

        await nextTick();

        expect(post).toHaveBeenCalledWith("/read");
        expect(shown.get("[data-proposal-reading]").text()).toBe("Reading parcel.example");
        expect(shown.find("[data-proposal-read-again]").exists()).toBe(false);

        Object.assign(forms[0], { processing: false, errors: { address: "Not reached" } });

        await nextTick();

        expect(shown.find("[data-proposal-reading]").exists()).toBe(false);
        expect(shown.text()).toContain("Not reached");

        await shown.get("[data-proposal-read-again]").trigger("click");

        expect(post).toHaveBeenCalledTimes(2);
        expect(shown.find("[data-proposal-reading]").exists()).toBe(true);
    });

    it("denies the proposal while the address is still being read", async () => {
        const shown = mount(ProposalReadingForm, { props: { readingForm } });

        await shown.get("[data-proposal-refuse]").trigger("click");

        expect(post).toHaveBeenLastCalledWith("/refuse");
    });
});
