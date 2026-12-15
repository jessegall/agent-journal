// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<object>()),
    router: { reload: (...options: unknown[]) => reload(...options), on: () => () => undefined },
}));

const { default: TransferDialog } = await import("./TransferDialog.vue");

const choiceAction = {
    label: "Leave out",
    icon: null,
    href: "/actions/choose",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
};

describe("TransferDialog", () => {
    it("reads the transfers when it opens and shows its own direction's files with their choice", async () => {
        const view = mount(hosted(TransferDialog), { attachTo: document.body, props: { direction: "send" } });

        const read = reload.mock.calls[0]?.[0];

        expect(read).toMatchObject({ only: ["transfers"] });

        await view.setProps({
            direction: "send",
            transfers: {
                transfers: [
                    {
                        direction: "send",
                        title: "Send your files",
                        line: "Choose the files, then run this.",
                        command: "journal tools send 01JTRANSFERAAAAAAAAAAAAAAA",
                        choices: [{ path: "README", change: "Changed", size: "4 B", isChosen: true, choiceAction }],
                        unsupported: ["pipe"],
                    },
                    {
                        direction: "get",
                        title: "Get the files",
                        line: "Run this.",
                        command: "journal tools preview get",
                        choices: [{ path: "server.txt", change: "New", size: "2 B", isChosen: true, choiceAction }],
                        unsupported: [],
                    },
                ],
            },
        });
        read.onSuccess();
        await nextTick();

        const contents = document.body.querySelector("[data-transfer]")?.textContent ?? "";

        expect(contents).toContain("README");
        expect(contents).toContain("Leave out");
        expect(contents).toContain("pipe");
        expect(contents).not.toContain("server.txt");
        view.unmount();
    });
});
