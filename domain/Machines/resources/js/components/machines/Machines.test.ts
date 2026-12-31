// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { rememberAsked } from "@shared/askedActions";
import type { PageActionData } from "@generated/types/core";
import type { MachineLinesData } from "@generated/types/machines";
import MachineLines from "./MachineLines.vue";
import { translate } from "@shared/translate";

const page = vi.hoisted(() => ({ props: { errors: {} as Record<string, string> } }));

vi.mock("@inertiajs/vue3", async (actual) => ({ ...(await actual()), usePage: () => page }));

const CONNECT = { label: "Connect machine", method: "post", href: "/settings/machines/line" } as PageActionData;
const EMPTY = { hostsAgents: null, runsProcesses: null, request: null, program: null } as MachineLinesData;
const LINE = { command: "curl -fsSL https://journal.example/install/abc | sh", notice: null };

function mountLines(lines: MachineLinesData) {
    return mount(MachineLines, {
        props: { lines, actions: [CONNECT] },
        global: { stubs: { PageActionButton: true } },
    });
}

describe("what waits for a machine", () => {
    beforeEach(() => {
        page.props.errors = {};
    });

    it("shows that the program is being got, with no button to press", () => {
        const part = mountLines({ ...EMPTY, program: { text: "Getting the program", retry: null } });

        expect(part.text()).toContain("Getting the program");
        expect(part.find("[data-command-pending]").exists()).toBe(true);
    });

    it("shows that the program did not come, with the button that presses again", () => {
        const part = mountLines({ ...EMPTY, program: { text: "Couldn’t get the program", retry: CONNECT } });

        expect(part.text()).toContain("Couldn’t get the program");
        expect(part.findComponent({ name: "PageActionButton" }).props("action")).toEqual(CONNECT);
        expect(part.find("[data-command-pending]").exists()).toBe(false);
    });

    it("shows a refusal of the press where the button stands", () => {
        page.props.errors = { machine: "Turn on My network" };

        expect(mountLines(EMPTY).get("[data-machine-refusal]").text()).toBe("Turn on My network");
    });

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

    it("says what to do when the command for runs doesn’t answer, and not for the one that hosts agents", () => {
        expect(mountLines({ ...EMPTY, runsProcesses: LINE }).text()).toContain(
            translate("machines.frontend.no_answer"),
        );
        expect(mountLines({ ...EMPTY, hostsAgents: LINE }).text()).not.toContain(
            translate("machines.frontend.no_answer"),
        );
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
