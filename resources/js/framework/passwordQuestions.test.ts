// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import PasswordDialog from "@components/dialog/PasswordDialog.vue";
import { passwordPrompt } from "@shared/passwordPrompt";
import { holdServer, settle, type HeldRequest, type HeldServer } from "@shared/testing/heldServer";
import { shownToasts } from "@shared/toasts";
import { PasswordQuestionMiddleware } from "./passwordQuestions";

const page = { component: "Shelf", props: { errors: {} }, url: "/shelf", version: "1" };
const about = { "journal-password": "refused" };

const question = {
    id: "kept",
    title: "Confirm your password",
    action: "Clear Fiction",
    passwordLabel: "Password",
    submit: "Confirm",
};

describe("PasswordQuestionMiddleware", () => {
    let server: HeldServer;
    let dialog: ReturnType<typeof mount>;

    beforeEach(async () => {
        shownToasts.value = [];
        server = await holdServer(page, [new PasswordQuestionMiddleware(passwordPrompt)]);
        dialog = mount(PasswordDialog, { attachTo: document.body, global: { stubs: { teleport: true } } });
    });

    afterEach(() => {
        dialog.unmount();
        server.stop();
    });

    /** Posts what needs the password, up to the question on screen. */
    async function post() {
        const callbacks = { onSuccess: vi.fn(), onError: vi.fn(), onFinish: vi.fn() };

        router.post("/shelf/clear", { shelf: "Fiction" }, callbacks);
        await settle();
        await last().refuse(423, { "journal-password": "needed" }, question);

        return callbacks;
    }

    function last(): HeldRequest {
        return server.requests.at(-1)!;
    }

    async function type(password: string): Promise<void> {
        await dialog.get("input").setValue(password);
        await dialog.get("[data-password-form]").trigger("submit");
        await settle();
    }

    it("asks for the password, sends it with the id, and hands the answer to the first request", async () => {
        const callbacks = await post();

        expect(dialog.text()).toContain("Confirm your password");
        expect(dialog.text()).toContain("Clear Fiction");
        expect(callbacks.onFinish).not.toHaveBeenCalled();

        await type("secret-words");

        expect(last().path).toBe("/confirm-password");
        expect(last().sent).toEqual({ id: "kept", password: "secret-words" });

        await last().answer({ ...page, props: { errors: {}, isCleared: true } });

        expect(callbacks.onSuccess).toHaveBeenCalledOnce();
        expect(callbacks.onFinish).toHaveBeenCalledOnce();
        expect(dialog.find("input").exists()).toBe(false);
    });

    it("says what is wrong with the password and lets the user try again", async () => {
        const callbacks = await post();

        await type("wrong");
        await last().refuse(422, about, { errors: { password: ["Wrong password."] } });

        expect(dialog.text()).toContain("Wrong password.");
        expect(dialog.get("input").element.value).toBe("");

        await type("secret-words");
        await last().answer(page);

        expect(callbacks.onSuccess).toHaveBeenCalledOnce();
    });

    it("leaves the page as it was when the dialog is closed", async () => {
        const callbacks = await post();

        await dialog.get("[data-password-cancel]").trigger("click");
        await settle();

        expect(server.requests).toHaveLength(1);
        expect(callbacks.onFinish).toHaveBeenCalledOnce();
        expect(callbacks.onSuccess).not.toHaveBeenCalled();
        expect(callbacks.onError).not.toHaveBeenCalled();
        expect(dialog.find("input").exists()).toBe(false);
        expect(shownToasts.value).toEqual([]);
    });

    it("closes with a notice when the request waited too long", async () => {
        const callbacks = await post();

        await type("secret-words");
        await last().refuse(410, about, { message: "Took too long. Try again." });

        expect(shownToasts.value.map(({ text }) => text)).toEqual(["Took too long. Try again."]);
        expect(callbacks.onFinish).toHaveBeenCalledOnce();
        expect(dialog.find("input").exists()).toBe(false);
    });

    it("stays open while the password is on its way", async () => {
        const callbacks = await post();

        await type("secret-words");
        passwordPrompt.cancel();
        await settle();

        expect(callbacks.onFinish).not.toHaveBeenCalled();

        await last().answer(page);

        expect(callbacks.onSuccess).toHaveBeenCalledOnce();
    });

    it("goes away with the visit it belongs to", async () => {
        await post();

        router.cancelAll();
        await settle();
        await nextTick();

        expect(dialog.find("input").exists()).toBe(false);
    });
});
