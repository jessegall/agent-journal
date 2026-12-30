// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { afterEach, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { sendProcess } from "@shared/testing/shownProcesses";
import ProcessMark from "./ProcessMark.vue";
import type { ProcessMarkData } from "@generated/types/chat";

const reload = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
    http: { getClient: () => ({ request: () => new Promise(() => undefined) }) },
}));

vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ reload }) }));
vi.mock("@shared/echo", async () => (await import("@shared/testing/shownProcesses")).echoOfProcesses);
vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "ada" }));

function contentOf(given: Partial<ProcessMarkData> = {}): ProcessMarkData {
    return {
        processId: "one",
        type: "Command",
        icon: "term",
        command: "npm test",
        output: "",
        emptyText: "No output yet.",
        elapsedMs: 2000,
        exitCode: null,
        isRunning: true,
        isWaiting: false,
        ...given,
    };
}

afterEach(() => {
    reload.mockClear();
    vi.useRealTimers();
});

it("counts on each second while the command runs, and is read once more when it ended", async () => {
    vi.useFakeTimers();

    const view = mount(ProcessMark, { props: { content: contentOf() } });

    vi.advanceTimersByTime(3000);
    await nextTick();

    expect(view.get("[data-process-elapsed]").text()).toBe("5 s");
    expect(reload).not.toHaveBeenCalled();

    sendProcess("one", { isOver: true });

    expect(reload).toHaveBeenCalledOnce();

    await view.setProps({ content: contentOf({ isRunning: false, elapsedMs: 4200, exitCode: 0 }) });
    vi.advanceTimersByTime(3000);
    await nextTick();

    expect(view.get("[data-process-elapsed]").text()).toBe("4 s");
    expect(view.find("[data-process-exit]").exists()).toBe(true);
    expect(reload).toHaveBeenCalledOnce();

    view.unmount();
});

it("keeps the time still while the command waits elsewhere", async () => {
    vi.useFakeTimers();

    const view = mount(ProcessMark, { props: { content: contentOf({ isWaiting: true }) } });
    const shownAtFirst = view.get("[data-process-elapsed]").text();

    vi.advanceTimersByTime(3000);
    await nextTick();

    expect(view.get("[data-process-elapsed]").text()).toBe(shownAtFirst);
});

it("shows no exit code while none is known", () => {
    const view = mount(ProcessMark, { props: { content: contentOf({ isRunning: false }) } });

    expect(view.find("[data-process-exit]").exists()).toBe(false);
    expect(view.get("[data-process-command]").text()).toBe("npm test");

    view.unmount();
});

it("shows the icon of its type, named by the type", () => {
    const view = mount(ProcessMark, { props: { content: contentOf({ type: "Test", icon: "flask" }) } });

    expect(view.get("[data-process-icon]").attributes("aria-label")).toBe("Test");
    expect(view.findAll("[data-process-icon] svg")).toHaveLength(1);

    view.unmount();
});
