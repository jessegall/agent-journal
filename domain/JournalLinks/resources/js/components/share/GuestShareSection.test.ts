// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import GuestShareSection from "./GuestShareSection.vue";

vi.mock("@shared/translate", () => ({
    translate: (key: string, values: Record<string, unknown> = {}) => [key, ...Object.values(values)].join(" "),
}));

const CONTENT = {
    createHref: "/chats/one/guest-links",
    guests: [],
    places: 5,
    isTunnel: true,
    address: "https://journal.example",
    agentName: "Ada",
    setUpHref: null,
    restriction: null,
};

function section(content: Partial<typeof CONTENT>): ReturnType<typeof mount> {
    return mount(GuestShareSection, {
        props: { content: { ...CONTENT, ...content } } as never,
        global: { stubs: { StepButtons: false } },
    });
}

describe("the guest links of a chat", () => {
    it("opens the form at once without a guest, with the warning of a tunnel", () => {
        const shown = section({});

        expect(shown.find("[data-guest-form]").exists()).toBe(true);
        expect(shown.text()).toContain("Ada");
    });

    it("says there is no address in place of the form", () => {
        const shown = section({ address: null as never, restriction: "Ask the owner" as never });

        expect(shown.find("[data-guest-no-address]").exists()).toBe(true);
        expect(shown.find("[data-guest-form]").exists()).toBe(false);
    });

    it("offers to replace a link nobody took, and not the access of a guest", () => {
        const row = { id: "one", name: "Unused link", role: "Read only", until: "2027-01-07T14:31:00Z" };
        const guests = [
            { ...row, isJoined: false, isOnline: false, end: { label: "End link" } },
            { ...row, id: "two", isJoined: true, isOnline: true, end: { label: "End access" } },
        ];
        const shown = mount(GuestShareSection, {
            props: { content: { ...CONTENT, guests } } as never,
            global: { stubs: { StepButtons: false, PageActionButton: true } },
        });

        expect(shown.findAll("[data-guest-replace]")).toHaveLength(1);
    });
});
