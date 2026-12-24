// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { MessageTaskOfferData, TextTaskOfferData } from "@generated/types/tasks";
import type { CreationFormData } from "@generated/types/core";

const open = vi.fn();

vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ open }) }));

const { default: MessageTaskOffer } = await import("./MessageTaskOffer.vue");
const { default: TextTaskOffer } = await import("./TextTaskOffer.vue");
const { default: NewTaskDialog } = await import("../dialog/NewTaskDialog.vue");

const dialog = { key: "tasks.new-task-dialog", recordId: null, component: null };
const offer = { dialog, record: "document:d1" } as unknown as TextTaskOfferData & MessageTaskOfferData;

beforeEach(() => open.mockClear());

describe("a task of chosen words", () => {
    it("opens a new task with the words quoted and the document they come from", async () => {
        const view = mount(TextTaskOffer, { props: { offer, words: "Copy the files.\nThen the photos." } });

        await view.get("[data-task-of-words]").trigger("click");

        expect(view.emitted("taken")).toHaveLength(1);
        expect(open.mock.calls[0][0]).toBe(dialog);
        expect(open.mock.calls[0][1].props()).toEqual({
            brief: "> Copy the files.\n> Then the photos.\n\nFrom document:d1\n",
        });
    });

    it("is an icon in the toolbar of a text that is written", async () => {
        const view = mount(TextTaskOffer, { props: { offer, words: "the files", isIcon: true } });
        const button = view.get("[data-task-of-words]");

        expect(button.text()).toBe("");
        await button.trigger("click");
        expect(open).toHaveBeenCalledOnce();
    });

    it("names the message in a chat, and offers nothing for words that are being typed", async () => {
        const view = mount(MessageTaskOffer, { props: { offer, words: "the files", message: { id: "m1" } } });

        await view.get("[data-task-of-words]").trigger("click");
        expect(open.mock.calls[0][1].props().brief).toContain("From message:m1");

        await view.setProps({ message: null });
        expect(view.find("[data-task-of-words]").exists()).toBe(false);
    });

    it("fills the brief of the form with the words", () => {
        const field = { label: "", type: "text", value: null, parentName: null, options: [], chosen: [] };
        const content = {
            title: "New task",
            fields: [
                { ...field, name: "title" },
                { ...field, name: "brief" },
            ],
        } as unknown as CreationFormData;

        const view = mount(NewTaskDialog, {
            props: { content, brief: "> the files" },
            global: { stubs: { CreationDialog: true } },
        });
        const fields = view.getComponent({ name: "CreationDialog" }).props("form").fields;

        expect(fields.map(({ value }: { value: string | null }) => value)).toEqual([null, "> the files"]);
    });
});
