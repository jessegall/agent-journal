// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import UpdateLogDialog from "./UpdateLogDialog.vue";

const props = reactive<{
    updateBar: { status: string; stepLabel?: string; detail?: string } | null;
    shell: { projectFolders: string[] };
}>({
    updateBar: null,
    shell: { projectFolders: [] },
});
const router = vi.hoisted(() => ({ reload: vi.fn() }));
const live = vi.hoisted(() => ({
    send: (_: { after: number; lines: string[] }) => {},
    connect: (_: string) => {},
}));

vi.mock("@inertiajs/vue3", () => ({
    router,
    usePage: () => ({ props }),
}));

vi.mock("@shared/echo", () => ({
    journalEcho: () => ({
        private: () => ({
            listen: (_: string, listener: typeof live.send) => (live.send = listener),
            stopListening: vi.fn(),
        }),
        connector: {
            onConnectionChange: (listener: typeof live.connect) => {
                live.connect = listener;

                return vi.fn();
            },
        },
    }),
}));

vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "user" }));

enableAutoUnmount(afterEach);

function openLog() {
    return mount(UpdateLogDialog, {
        props: { content: { before: 0, lines: ["Updating to bbbbbbb", "Building"] } },
        global: { stubs: { OpenedDialog: { template: "<div><slot /></div>" } } },
    });
}

function outputOf(dialog: ReturnType<typeof openLog>): string {
    return dialog.get("[data-command-output]").text();
}

describe("the log of an update", () => {
    beforeEach(() => {
        props.updateBar = null;
        vi.clearAllMocks();
    });

    it("adds the new lines at the end without reading anything", async () => {
        const dialog = openLog();

        live.send({ after: 2, lines: ["Updated"] });
        await nextTick();

        expect(outputOf(dialog)).toBe("Updating to bbbbbbb\nBuilding\nUpdated");
        expect(router.reload).not.toHaveBeenCalled();
    });

    it("shows only the lines of a new update", async () => {
        const dialog = openLog();

        live.send({ after: 0, lines: ["Updating to ccccccc"] });
        await nextTick();

        expect(outputOf(dialog)).toBe("Updating to ccccccc");
    });

    it("reads the log again when lines were missed", () => {
        openLog();

        live.send({ after: 9, lines: ["Updated"] });

        expect(router.reload).toHaveBeenCalledOnce();
    });

    it("says above the log what the running update does", async () => {
        const dialog = openLog();

        props.updateBar = { status: "working", stepLabel: "Building", detail: "Program 3 of 3" };
        await nextTick();

        expect(dialog.get("[data-update-pulse]").text()).toContain("Building");
        expect(dialog.get("[data-update-pulse]").text()).toContain("Program 3 of 3");
    });

    it("reads the log again once the connection is back and when the update ends", async () => {
        openLog();

        live.connect("unavailable");
        live.connect("connected");
        props.updateBar = { status: "failed" };
        await nextTick();

        expect(router.reload).toHaveBeenCalledTimes(2);
    });
});
