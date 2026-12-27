// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import InboxReader from "./InboxReader.vue";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    router: { on: () => () => undefined },
    InfiniteScroll: { template: "<div><slot /></div>" },
}));

describe("InboxReader", () => {
    it("draws the inbox's reader with its messages below its members", () => {
        const view = mount(InboxReader, {
            props: {
                reader: {
                    image: null,
                    title: "Team",
                    fields: [],
                    sections: [],
                    settings: [],
                    pills: [],
                    hasFoldedBody: false,
                    factSections: [],
                    notices: [],
                    facts: [],
                    badge: null,
                    contextMenu: null,
                    menu: null,
                    textBlocks: [],
                },
                members: { title: "Members", lines: [{ text: "Ada" }] },
                messages: { title: "Messages", items: [{ text: "Hello", note: "Message 1" }] },
            },
        });

        expect(view.findAll("section h3").map((heading) => heading.text())).toEqual(["Members", "Messages"]);
    });
});
