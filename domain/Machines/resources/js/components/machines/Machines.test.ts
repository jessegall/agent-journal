// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it } from "vitest";
import { rememberAsked } from "@shared/askedActions";
import type { PageActionData } from "@generated/types/core";
import type { MachineLinesData } from "@generated/types/machines";
import MachineLines from "./MachineLines.vue";

const CONNECT = { label: "Connect machine", method: "post", href: "/settings/machines/line" } as PageActionData;
const EMPTY = { hostsAgents: null, runsProcesses: null, request: null } as MachineLinesData;
const LINE = { command: "curl -fsSL https://journal.example/install/abc | sh", notice: null };

function mountLines(lines: MachineLinesData) {
    return mount(MachineLines, {
        props: { lines, actions: [CONNECT] },
        global: { stubs: { PageActionButton: true } },
    });
}

describe("what waits for a machine", () => {
    it("shows the terminal block with a spinner at the press, before any answer", async () => {
        const part = mountLines(EMPTY);
        expect(part.find("[data-machine-line]").exists()).toBe(false);

        const press = rememberAsked(CONNECT);
        await nextTick();

        expect(part.find("[data-command-pending]").exists()).toBe(true);
        expect(part.find("[data-command-text]").exists()).toBe(false);

        press.onFinish?.(undefined as never);
    });

    it("shows the line to paste once the answer brings it", async () => {
        const part = mountLines({ ...EMPTY, runsProcesses: LINE });

        expect(part.get("[data-command-text]").text()).toBe(LINE.command);
    });

    it("shows the four words of the machine that asks", () => {
        const request = {
            name: "Tower",
            words: ["apple", "bridge", "cloud", "dream"],
            from: "192.168.1.5",
            allowed: "3 at once",
            approve: CONNECT,
        };
        const part = mountLines({ ...EMPTY, request });

        expect(part.findAll("[data-code]").map((word) => word.text())).toEqual(request.words);
        expect(part.text()).toContain("Tower");
    });
});
