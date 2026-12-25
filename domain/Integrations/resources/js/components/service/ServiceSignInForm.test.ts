// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ServiceSignInFormData } from "@generated/types/integrations";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { on: () => () => undefined },
    useForm: (values: object) => {
        let transform = (typed: object): object => typed;

        const form = reactive({
            ...values,
            errors: {},
            processing: false,
            dontRemember: () => form,
            reset: vi.fn(),
            transform: (change: typeof transform) => {
                transform = change;

                return form;
            },
            post: (href: string) => post(href, transform({ ...form })),
        });

        return form;
    },
    usePage: () => ({ props: {} }),
}));

vi.mock("@components/layout/PageComponent.vue", () => ({
    default: {
        emits: ["choose"],
        template: `<button data-pick @click="$emit('choose', { name: 'Stock key', token: '[[secret:1]]' })" />`,
    },
}));

const { default: ServiceSignInForm } = await import("./ServiceSignInForm.vue");

const tokenField = {
    name: "token",
    label: "Token",
    type: "key",
    note: null,
    laterStep: null,
};

const signInForm = {
    addressLabel: "Address",
    address: { text: "https://api.stock.example/v1", previous: null },
    note: "Only for api.stock.example",
    wayLabel: "Sign in with",
    ways: [{ key: "token", label: "Token", fields: [tokenField] }],
    storeHref: "/sign-in",
    submit: "Continue",
    pageHref: "/page",
    skipLabel: null,
    cancelLabel: null,
    refuseHref: null,
    pageLabel: null,
    keyPicker: { owner: "secrets", path: "exports/SecretPicker" },
    givenClient: null,
} as unknown as ServiceSignInFormData;

describe("ServiceSignInForm", () => {
    beforeEach(() => post.mockClear());

    it("signs in with a saved key, which stands in the field until it is taken away", async () => {
        const shown = mount(ServiceSignInForm, { props: { signInForm } });
        const submit = shown.get<HTMLButtonElement>("[data-service-sign-in-submit]");

        expect(submit.element.disabled).toBe(true);

        await shown.get("[data-pick]").trigger("click");

        expect(shown.get("[data-saved-key]").text()).toContain("Stock key");
        expect(submit.element.disabled).toBe(false);

        await submit.trigger("click");

        expect(post).toHaveBeenCalledWith(
            "/sign-in",
            expect.objectContaining({
                choice: "token",
                keys: { token: "[[secret:1]]" },
            }),
        );

        await shown.get("[data-remove-saved-key]").trigger("click");

        expect(shown.find("[data-saved-key]").exists()).toBe(false);
        expect(submit.element.disabled).toBe(true);
    });
});
