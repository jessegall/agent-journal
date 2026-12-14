// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";
import TransferFileList from "./TransferFileList.vue";

const choiceAction = {
    label: "Choose",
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

describe("TransferFileList", () => {
    it("lists each file with what happens to it, its size and its choice, then the files it cannot move", () => {
        const view = mount(hosted(TransferFileList), {
            props: {
                choices: [{ path: "notes.txt", change: "New", size: "12 B", isChosen: false, choiceAction }],
                unsupported: ["pipe"],
            },
        });

        expect(view.text()).toContain("notes.txt");
        expect(view.text()).toContain("12 B");
        expect(view.text()).toContain("Choose");
        expect(view.text()).toContain("pipe");
    });

    it("shows no section of files it cannot move when there are none", () => {
        const view = mount(hosted(TransferFileList), { props: { choices: [], unsupported: [] } });

        expect(view.find("[data-transfer-choices]").exists()).toBe(true);
        expect(view.text()).not.toContain("Cannot be moved");
    });
});
