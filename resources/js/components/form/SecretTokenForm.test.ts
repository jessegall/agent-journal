// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";

const posts = vi.hoisted(() => [] as { url: string; token: string }[]);

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: { token: string }) => {
        const form = reactive({
            ...data,
            errors: {},
            processing: false,
            post: (url: string, options: { onFinish?: () => void }) => {
                posts.push({ url, token: form.token });
                options.onFinish?.();
            },
            reset: () => {
                form.token = "";
            },
        });

        return form;
    },
}));

const { default: SecretTokenForm } = await import("@components/form/SecretTokenForm.vue");

describe("SecretTokenForm", () => {
    it("sends the token to the named address from a password field, and empties the field after", async () => {
        const props = { address: "/integrations/github/token", label: "GitHub token", sendLabel: "Connect GitHub" };
        const view = mount(SecretTokenForm, { props });
        const field = view.get("input[type='password']");

        await field.setValue("gho_token");
        await view.get("form").trigger("submit");
        await flushPromises();

        expect(posts).toEqual([{ url: "/integrations/github/token", token: "gho_token" }]);
        expect((field.element as HTMLInputElement).value).toBe("");
    });
});
