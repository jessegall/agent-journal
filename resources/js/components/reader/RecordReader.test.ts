// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import { navigated } from "@shared/testing/recordNavigation";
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
                    settings: [],
                    pills: [],
                    factSections: [],
                    notices: [],
                    facts: [],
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
                    settings: [],
                    pills: [],
                    factSections: [],
                    notices: [],
                    facts: [],
                    textBlocks: [],
                    contextMenu: null,
                    menu: null,
                },
            },
        });

        expect(view.find("dl").exists()).toBe(false);
        expect(view.find("section").exists()).toBe(false);
    });

    it("shows the record's number and actions with no status, and opens an action's form", async () => {
        const form = {
            dialog: { key: "notes.start", recordId: null, component: null },
            title: "Start note 7",
            fields: [],
            submit: "Start",
            cancel: "Cancel",
            url: "/notes/t1/start",
            draftUrl: null,
            description: null,
        };
        const start = {
            label: "Start",
            icon: null,
            href: null,
            dialog: { key: "notes.start", recordId: null, component: null },
            options: [],
            isDrafted: false,
            optionsLabel: null,
            only: [],
            method: "get" as const,
            confirm: null,
            isDownload: false,
            isDangerous: false,
            disabledReason: null,
            adds: null,
            key: null,
        };
        const startAction: PageMenuActionData = { type: "page", page: start };
        const view = mount(hosted(RecordReader), {
            attachTo: document.body,
            props: {
                reader: {
                    title: "Fix the socket",
                    meta: "Note 7",
                    fields: [],
                    sections: [],
                    settings: [],
                    pills: [],
                    factSections: [],
                    notices: [],
                    facts: [],
                    textBlocks: [],
                    contextMenu: { mark: "record/note:t1" },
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
                                        adds: null,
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

        expect(view.get("[data-record-meta]").text()).toBe("Note 7");
        expect(view.find("[data-state-badge]").exists()).toBe(false);

        await view.get("[data-reader-primary]").trigger("click");

        expect(document.body.textContent).toContain("Start note 7");
        view.unmount();
    });

    it("shows the leading actions as buttons and leaves the rest and the delete to the menu", () => {
        const actionOf = (label: string, isDangerous = false): PageMenuActionData => ({
            type: "page",
            page: {
                label,
                icon: null,
                href: `/${label}`,
                dialog: null,
                options: [],
                isDrafted: false,
                optionsLabel: null,
                only: [],
                method: "get",
                confirm: null,
                isDownload: false,
                isDangerous,
                disabledReason: null,
                adds: null,
                key: null,
            },
        });
        const itemOf = (action: PageMenuActionData) => ({
            key: action.page.label,
            label: action.page.label,
            icon: null,
            action,
            items: [],
            disabledReason: null,
            adds: null,
            dangerous: action.page.isDangerous,
            shortcut: null,
        });
        const reader = {
            title: "Atlas",
            fields: [],
            sections: [],
            settings: [],
            pills: [],
            factSections: [],
            notices: [],
            facts: [],
            textBlocks: [],
            contextMenu: { mark: "record/project:p1" },
            menu: {
                key: "record",
                subject: "project:p1",
                forms: [],
                groups: [
                    { key: "primary", items: ["Edit", "Check"].map((label) => itemOf(actionOf(label))) },
                    { key: "actions", items: ["Link", "Back up"].map((label) => itemOf(actionOf(label))) },
                    { key: "delete", items: [itemOf(actionOf("Delete", true))] },
                ],
            },
        };
        const view = mount(hosted(RecordReader), { props: { reader } });

        expect(view.findAll("[data-page-action]").map((button) => button.text())).toEqual(["Edit", "Check"]);
        expect(view.get("[data-reader-primary]").text()).toBe("Edit");
    });

    it("ends its header with Close back to the list, and names its number and facts under its title", () => {
        const view = mount(hosted(navigated(RecordReader, { close: { href: "/notes" } })), {
            props: {
                reader: {
                    title: "Show the delivery time",
                    meta: "Note 48",
                    icon: "todos",
                    facts: ["Nora works on it", "Last log 4 minutes ago", "Third"],
                    fields: [],
                    sections: [],
                    settings: [],
                    pills: [],
                    factSections: [],
                    notices: [],
                    textBlocks: [],
                    contextMenu: null,
                    menu: null,
                },
            },
        });

        expect(view.get("[data-record-header] a[data-record-close]").attributes("href")).toBe("/notes");
        expect(view.get("[data-record-meta]").text()).toBe("Note 48");
        expect(view.get("[data-reader-meta]").text()).toBe("Nora works on it · Last log 4 minutes ago · Third");
    });
});
