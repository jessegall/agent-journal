// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import LocalFolderPicker from "@components/projects/LocalFolderPicker.vue";
import MachineFolder from "./MachineFolder.vue";

const post = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ router: { post, visit: vi.fn(), on: vi.fn() } }));

const cursor = {
    runId: "01J0000000000000000000RUN1",
    revision: 2,
    stepKey: "machine-folder",
    setupTitle: "Welcome",
    stage: 2,
    stageCount: 4,
    isLast: false,
    dismissLabel: "Not right now",
};
const page = {
    cursor,
    layout: {
        title: "Choose a folder",
        line: "A line",
        back: { label: "Back", choice: "back" },
        primary: { label: "Choose a folder", choice: null },
        options: [],
        isCentred: false,
        isWide: false,
        finishLaterLine: "Finish later",
    },
    commandChoice: "cli",
};

describe("the machine folder step", () => {
    it("connects the path confirmed from the search on the revision it shows", async () => {
        const view = mount(MachineFolder, { props: page });

        view.getComponent(LocalFolderPicker).vm.$emit("confirm", "01J00000000000000000SEARCH", "/srv/shop");

        expect(post).toHaveBeenCalledWith(
            expect.stringContaining(`${cursor.runId}/machine-folder`),
            { revision: cursor.revision, id: "01J00000000000000000SEARCH", path: "/srv/shop" },
            expect.anything(),
        );
    });
});
