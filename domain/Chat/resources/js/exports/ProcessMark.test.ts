// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { afterEach, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import ProcessMark from "./ProcessMark.vue";
import type { ProcessMarkData } from "@generated/types/chat";

const reload = vi.hoisted(() => vi.fn());
const isReading = vi.hoisted(() => ({ value: false }));

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ reload, isReading }) }));

function contentOf(given: Partial<ProcessMarkData> = {}): ProcessMarkData {
    return {
        command: "npm test",
        output: "",
        emptyText: "No output yet.",
        elapsedMs: 2000,
        exitCode: null,
        isRunning: true,
        ...given,
    };
}

afterEach(() => {
    isReading.value = false;
    reload.mockClear();
    vi.useRealTimers();
});

it("counts on each second while the command runs and settles on the time it is given once it ended", async () => {
    vi.useFakeTimers();

    const view = mount(ProcessMark, { props: { content: contentOf() } });

    vi.advanceTimersByTime(3000);
    await nextTick();

    expect(view.get("[data-process-elapsed]").text()).toBe("5 s");
    expect(reload).toHaveBeenCalledOnce();

    await view.setProps({ content: contentOf({ isRunning: false, elapsedMs: 4200, exitCode: 0 }) });
    vi.advanceTimersByTime(3000);
    await nextTick();

    expect(view.get("[data-process-elapsed]").text()).toBe("4 s");
    expect(view.find("[data-process-exit]").exists()).toBe(true);
    expect(reload).toHaveBeenCalledOnce();

    view.unmount();
});

it("waits for an answer that takes long before it asks again", async () => {
    vi.useFakeTimers();

    const view = mount(ProcessMark, { props: { content: contentOf() } });

    isReading.value = true;
    vi.advanceTimersByTime(12_000);

    expect(reload).not.toHaveBeenCalled();

    isReading.value = false;
    vi.advanceTimersByTime(3000);

    expect(reload).toHaveBeenCalledOnce();

    view.unmount();
});

it("shows no exit code while none is known", () => {
    const view = mount(ProcessMark, { props: { content: contentOf({ isRunning: false }) } });

    expect(view.find("[data-process-exit]").exists()).toBe(false);
    expect(view.get("[data-process-command]").text()).toBe("npm test");

    view.unmount();
});
