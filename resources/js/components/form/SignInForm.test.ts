// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { SignInFormData } from "@generated/types/core";
import type { SubmittedForm } from "@shared/testing/inertiaForms";

const submitted: SubmittedForm[] = vi.hoisted(() => []);

vi.mock("@inertiajs/vue3", async () => {
    const { standInInertia } = await import("@shared/testing/inertiaPage");
    const { standInForm } = await import("@shared/testing/inertiaForms");

    return standInInertia({ useForm: standInForm(submitted) });
});

const { default: SignInForm } = await import("./SignInForm.vue");

const form: SignInFormData = {
    fields: [
        {
            name: "server",
            label: "Server",
            type: "text",
            note: "From whoever runs it",
            laterStep: null,
        },
        {
            name: "username",
            label: "User name",
            type: "text",
            note: null,
            laterStep: null,
        },
        {
            name: "password",
            label: "Password",
            type: "password",
            note: null,
            laterStep: null,
        },
        {
            name: "master",
            label: "Password of the server",
            type: "password",
            note: null,
            laterStep: { title: "New account", submit: "Create account" },
        },
    ],
    pastedKeyFields: [
        { name: "server", label: "Server", type: "text", note: null, laterStep: null },
        { name: "secret", label: "Secret", type: "key", note: null, laterStep: null },
    ],
    storeHref: "/sign-in",
    keyPicker: null,
};

async function filledIn() {
    const view = mount(SignInForm, { props: { form } });

    await view.get("[data-sign-in-field=server] input").setValue("tunnel.example");
    await view.get("[data-sign-in-field=username] input").setValue("smith");
    await view.get("[data-sign-in-field=password] input").setValue("bikes-and-parts");

    return view;
}

describe("the form of a sign-in", () => {
    beforeEach(() => {
        submitted.length = 0;
    });

    it("asks only what is needed at first, and sends it once all is filled in", async () => {
        const empty = mount(SignInForm, { props: { form } });

        expect(empty.find("[data-sign-in-field=master]").exists()).toBe(false);
        expect(empty.get<HTMLButtonElement>("[data-sign-in-submit]").element.disabled).toBe(true);
        expect(empty.text()).toContain("Password is not saved");

        const view = await filledIn();

        await view.get("form").trigger("submit");

        expect(submitted[0].url).toBe("/sign-in");
    });

    it("opens the later step without an error once the service asks for it, and goes back", async () => {
        const view = await filledIn();

        await view.get("form").trigger("submit");
        submitted[0].options.onError?.({ master: "Needed" });
        await nextTick();

        expect(view.get("[data-sign-in-step]").text()).toBe("New account · tunnel.example · smith");
        expect(view.find("[data-sign-in-field=server]").exists()).toBe(false);
        expect(view.get("[data-sign-in-submit]").text()).toBe("Create account");
        expect(view.text()).not.toContain("Needed");

        await view.get("[data-sign-in-back]").trigger("click");

        expect(view.get<HTMLInputElement>("[data-sign-in-field=username] input").element.value).toBe("smith");
    });

    it("takes a pasted secret in place of a password, for the same server", async () => {
        const view = await filledIn();

        await view.get("[data-sign-in-paste]").trigger("click");

        expect(view.get<HTMLInputElement>("[data-sign-in-field=server] input").element.value).toBe("tunnel.example");
        expect(view.find("[data-sign-in-field=password]").exists()).toBe(false);

        await view.get("[data-sign-in-field=secret] input").setValue("from-my-computer");
        await view.get("form").trigger("submit");

        expect(submitted[0].data.answers).toEqual({ server: "tunnel.example", secret: "from-my-computer" });
    });

    it("offers no secret to paste for a service that takes none", () => {
        const view = mount(SignInForm, { props: { form: { ...form, pastedKeyFields: [] } } });

        expect(view.find("[data-sign-in-paste]").exists()).toBe(false);
    });
});
