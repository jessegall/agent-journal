// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import UpdateLogDialog from "./UpdateLogDialog.vue";

const props = reactive<{ updateBar: { status: string } | null }>({ updateBar: null });
const poll = { start: vi.fn(), stop: vi.fn() };
const router = vi.hoisted(() => ({ reload: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({
    router,
    usePage: () => ({ props }),
    usePoll: () => poll,
}));

function openLog(): void {
    mount(UpdateLogDialog, {
        props: { content: { log: "Building the new images" } },
        global: { stubs: { OpenedDialog: { template: "<div><slot /></div>" } } },
    });
}

describe("the log of an update", () => {
    beforeEach(() => {
        props.updateBar = null;
        vi.clearAllMocks();
    });

    it("is not read again while no update works", () => {
        props.updateBar = { status: "done" };

        openLog();

        expect(poll.start).not.toHaveBeenCalled();
        expect(router.reload).not.toHaveBeenCalled();
    });

    it("is read again until the update ends, and once more for its last lines", async () => {
        props.updateBar = { status: "working" };

        openLog();

        expect(poll.start).toHaveBeenCalledOnce();

        props.updateBar = { status: "failed" };
        await nextTick();

        expect(poll.stop).toHaveBeenCalledOnce();
        expect(router.reload).toHaveBeenCalledOnce();
    });
});
