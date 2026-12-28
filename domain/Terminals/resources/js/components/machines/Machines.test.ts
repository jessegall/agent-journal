// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";
import { rememberAsked } from "@shared/askedActions";
import type { PageActionData } from "@/generated/types/core";
import Machines from "./Machines.vue";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePoll: vi.fn(),
}));

const CONNECT = { label: "Connect machine", method: "post", href: "/settings/machines/line" } as PageActionData;
const LINE = { command: "curl -fsSL https://journal.example/install/abc | sh", notice: null };

const STUBS = { PageActionButton: true, MachineLimit: true, Menu: true, PageActionMenuItem: true };

function mountMachines(line: typeof LINE | null) {
    return mount(Machines, {
        props: { machines: [], line, connectMachine: CONNECT },
        global: { stubs: STUBS },
    });
}

describe("Connect machine", () => {
    it("shows the terminal block with a spinner at the press, before any answer", async () => {
        const part = mountMachines(null);
        expect(part.find("[data-machine-line]").exists()).toBe(false);

        const press = rememberAsked(CONNECT);
        await nextTick();

        expect(part.find("[data-machine-line] [data-terminal-command]").exists()).toBe(true);
        expect(part.find("[data-command-pending]").exists()).toBe(true);
        expect(part.find("[data-command-text]").exists()).toBe(false);
        expect(part.find("[data-command-copy]").exists()).toBe(false);

        press.onFinish?.(undefined as never);
    });

    it("puts the line in place of the spinner once the answer brings it", async () => {
        const part = mountMachines(null);
        const press = rememberAsked(CONNECT);
        await nextTick();

        await part.setProps({ line: LINE });
        press.onFinish?.(undefined as never);
        await nextTick();

        expect(part.find("[data-command-pending]").exists()).toBe(false);
        expect(part.get("[data-command-text]").text()).toBe(LINE.command);
    });

    it("takes the block away when the press fails and no line came", async () => {
        const part = mountMachines(null);
        const press = rememberAsked(CONNECT);
        await nextTick();

        press.onFinish?.(undefined as never);
        await nextTick();

        expect(part.find("[data-machine-line]").exists()).toBe(false);
    });
});
