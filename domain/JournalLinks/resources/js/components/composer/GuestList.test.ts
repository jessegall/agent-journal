// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { pageAction } from "@shared/testing/made";
import GuestList from "./GuestList.vue";

vi.mock("@shared/translate", () => ({
    translate: (key: string, values: Record<string, string> = {}) =>
        `${key.split(".").pop()} ${Object.values(values).join(" ")}`.trim(),
}));

const guest = {
    id: "one",
    name: "Guest",
    isJoined: true,
    isOnline: true,
    role: "Read only",
    until: "2027-01-07T14:31:00Z",
    end: pageAction({ label: "End access" }),
};

function shown(canEnd: boolean) {
    return mount(GuestList, {
        props: { content: { guests: [guest], canEnd, notices: ["Needs approval again: GitHub"] } },
        global: { stubs: { PageActionButton: { props: ["action"], template: "<button>{{ action.label }}</button>" } } },
    });
}

describe("GuestList", () => {
    it("shows who reads along, whether online and what they may do", () => {
        const text = shown(true).text();

        expect(text).toContain("Guest");
        expect(text).toContain("online");
        expect(text).toContain("Read only");
        expect(text).toContain("End access");
        expect(text).toContain("GitHub");
    });

    it("leaves the button out for who may not end a visit", () => {
        expect(shown(false).find("button").exists()).toBe(false);
    });
});
