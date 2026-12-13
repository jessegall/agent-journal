// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { shell } from "@shared/testing/shellTesting";
import type { PageMenuActionData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
}));

const { default: RecordReader } = await import("@components/reader/RecordReader.vue");

describe("RecordReader", () => {
    it("draws the record's title, fields, body and sections", () => {
        const view = mount(hosted(RecordReader), {
            props: {
                reader: {
                    title: "Note 7",
                    subtitle: "Fix the socket",
                    fields: [{ label: "Status", value: "open" }],
                    body: "The brief",
                    sections: [{ title: "Log", lines: [{ text: "Started", note: "10:00" }] }],
                    textBlocks: [],
                    contextMenu: null,
                    menu: null,
                },
            },
        });

        expect(view.get("h2").text()).toBe("Note 7");
        expect(view.get("dt").text()).toBe("Status");
        expect(view.get("dd").text()).toBe("open");
        expect(view.text()).toContain("The brief");
        expect(view.get("section h3").text()).toBe("Log");
        expect(view.get("li").text()).toBe("Started10:00");
    });

    it("leaves out the parts a record does not have", () => {
        const view = mount(hosted(RecordReader), {
            props: {
                reader: {
                    title: "Rule 2",
                    fields: [],
                    sections: [],
                    textBlocks: [],
                    contextMenu: null,
                    menu: null,
                },
            },
        });

        expect(view.find("dl").exists()).toBe(false);
        expect(view.find("section").exists()).toBe(false);
    });

    it("shows the record's number, state and actions, and opens an action's form", async () => {
        const form = {
            dialog: "notes.start",
            title: "Start note 7",
            fields: [],
            submit: "Start",
            cancel: "Cancel",
            url: "/notes/t1/start",
            draftUrl: null,
        };
        const start = {
            label: "Start",
            icon: null,
            href: null,
            dialog: "notes.start",
            options: [],
            isDrafted: false,
            optionsLabel: null,
            only: [],
            method: "get" as const,
            confirm: null,
            isDownload: false,
            isDangerous: false,
            disabledReason: null,
            key: null,
        };
        const startAction: PageMenuActionData = { type: "page", page: start };
        const view = mount(hosted(RecordReader), {
            attachTo: document.body,
            props: {
                reader: {
                    title: "Fix the socket",
                    meta: "Note 7",
                    state: { label: "Open", tone: "quiet" },
                    fields: [],
                    sections: [],
                    textBlocks: [],
                    contextMenu: "record/note:t1",
                    menu: {
                        key: "record",
                        subject: "note:t1",
                        forms: [form],
                        groups: [
                            {
                                key: "primary",
                                items: [
                                    {
                                        key: "notes.start",
                                        label: "Start",
                                        icon: null,
                                        action: startAction,
                                        items: [],
                                        disabledReason: null,
                                        dangerous: false,
                                        shortcut: null,
                                    },
                                ],
                            },
                        ],
                    },
                },
            },
        });

        expect(view.get("[data-reader-meta]").text()).toBe("Note 7");
        expect(view.get("[data-state-badge]").text()).toBe("Open");

        await view.get("button").trigger("click");

        expect(document.body.textContent).toContain("Start note 7");
        view.unmount();
    });
});
