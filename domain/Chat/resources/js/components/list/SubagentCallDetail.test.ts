// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { SubagentCallData } from "@generated/types/chat";

interface Reload {
    data: { call: string };
    onSuccess: (page: { props: { subagentCalls: SubagentCallData[] } }) => void;
    onFinish: () => void;
}

const { reload } = vi.hoisted(() => ({ reload: vi.fn<(options: Reload) => void>() }));

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
    router: { reload, on: () => () => undefined },
}));

const { default: SubagentCallDetail } = await import("./SubagentCallDetail.vue");

const CALL: SubagentCallData = {
    key: "c1",
    input: '{"task":"T-1"}',
    output: '{"title":"Read the routes"}',
    printed: null,
    refusal: null,
};

async function opened(calls: SubagentCallData[]) {
    const view = mount(SubagentCallDetail, { props: { callKey: "c1" } });
    const options = reload.mock.lastCall![0];

    options.onSuccess({ props: { subagentCalls: calls } });
    options.onFinish();
    await flushPromises();

    return view;
}

describe("SubagentCallDetail", () => {
    beforeEach(() => reload.mockReset());

    it("shows what the tool was given and what it answered", async () => {
        const view = await opened([CALL]);

        expect(reload.mock.lastCall![0].data).toEqual({ call: "c1" });
        expect(view.text()).toContain("T-1");
        expect(view.text()).toContain("Read the routes");
    });

    it("shows why a tool was refused, and that it answered nothing", async () => {
        const view = await opened([{ ...CALL, output: null, refusal: "Not now." }]);

        expect(view.get("[data-subagent-call-refusal]").text()).toBe("Not now.");
        expect(view.find("[data-subagent-call-no-output]").exists()).toBe(true);
    });

    it("offers to read it again when that failed", async () => {
        const view = await opened([]);

        await view.get("button").trigger("click");

        expect(reload).toHaveBeenCalledTimes(2);
    });
});
