// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import type { AccountCardData } from "@generated/types/agents";

type Options = { onSuccess: () => void };

const post = vi.hoisted(() => vi.fn());
const form = reactive({
    label: "",
    errors: {} as Record<string, string>,
    processing: false,
    post,
    clearErrors: () => (form.errors = {}),
});

vi.mock("@inertiajs/vue3", () => ({ useForm: () => form }));

const { default: AccountName } = await import("./AccountName.vue");

const account = { id: "1", name: "Home", line: "Claude", renameUrl: "/rename" } as AccountCardData;

async function renaming() {
    const wrapper = mount(AccountName, { props: { account }, slots: { default: "menu" }, attachTo: document.body });

    await wrapper.vm.rename();

    return wrapper;
}

describe("AccountName", () => {
    beforeEach(() => {
        post.mockReset();
        form.errors = {};
        form.processing = false;
    });

    it("turns the name into a field that holds it", async () => {
        const wrapper = mount(AccountName, { props: { account }, attachTo: document.body });
        await wrapper.get("[data-account-rename]").trigger("click");
        await nextTick();

        const input = wrapper.get("input").element;

        expect(input.value).toBe("Home");
        expect(document.activeElement).toBe(input);
    });

    it("leaves the name as text for a user the account was shared with", async () => {
        const wrapper = mount(AccountName, { props: { account: { ...account, renameUrl: null } } });

        await wrapper.vm.rename();

        expect(wrapper.find("input").exists()).toBe(false);
        expect(wrapper.find("[data-account-rename]").exists()).toBe(false);
        expect(wrapper.get("h2").text()).toBe("Home");
    });

    it("keeps the new name on Enter and shows it as text again", async () => {
        const wrapper = await renaming();

        await wrapper.get("input").setValue("Work");
        await wrapper.get("input").trigger("keydown", { key: "Enter" });

        expect(post).toHaveBeenCalledWith("/rename", expect.anything());

        (post.mock.calls[0][1] as Options).onSuccess();
        await nextTick();

        expect(wrapper.find("input").exists()).toBe(false);
    });

    it("keeps the new name when the field is left", async () => {
        const wrapper = await renaming();

        await wrapper.get("input").setValue("Work");
        await wrapper.get("input").trigger("blur");

        expect(post).toHaveBeenCalledOnce();
    });

    it("brings the old name back on Escape, and sends nothing", async () => {
        const wrapper = await renaming();

        await wrapper.get("input").setValue("Work");
        await wrapper.get("input").trigger("keydown", { key: "Escape" });

        expect(post).not.toHaveBeenCalled();
        expect(wrapper.get("h2").text()).toBe("Home");
    });

    it("brings the old name back when the field is empty or says the same", async () => {
        for (const label of ["  ", "Home"]) {
            const wrapper = await renaming();

            await wrapper.get("input").setValue(label);
            await wrapper.get("input").trigger("blur");

            expect(wrapper.find("input").exists()).toBe(false);
        }

        expect(post).not.toHaveBeenCalled();
    });

    it("shows a refusal in place of the line, with the field still open", async () => {
        const wrapper = await renaming();

        form.errors = { label: "taken" };
        await nextTick();

        expect(wrapper.get("[role=alert]").text()).toBe("taken");
        expect(wrapper.text()).not.toContain("Claude");
        expect(wrapper.find("input").exists()).toBe(true);
    });
});
