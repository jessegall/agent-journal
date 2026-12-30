// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ExtensionFieldData, ExtensionListData } from "@/generated/types/core";

const post = vi.fn();
const visit = vi.fn();
const cancel = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, string>) => ({ ...data, errors: {}, processing: false, post, cancel }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit, on: () => () => undefined },
    usePage: () => ({ props: {}, url: "/" }),
}));

const { default: ExtensionList } = await import("./ExtensionList.vue");

const field: ExtensionFieldData = {
    fetchUrl: "/actions/FetchExtensionCommand",
    stopUrl: "/settings/extensions/stop-look",
    stopLabel: "Stop",
    placeholder: "Paste a link to a repository",
    fieldLabel: "Link to a repository",
    reviewLabel: "Review",
    againLabel: "Try again",
    likeLabel: "Like",
    examples: ["wren/ticket-board"],
};

const list: ExtensionListData = {
    installedTitle: "Installed",
    installed: [],
    emptyText: "Nothing yet.",
    keptTitle: "Kept data",
    kept: [],
};

const props = { extensions: list, extensionFetch: null, extensionField: field };

describe("ExtensionList", () => {
    it("says nothing is installed and offers an example", async () => {
        const page = mount(ExtensionList, { props });

        expect(page.text()).toContain("Nothing yet.");

        await page.get("p button").trigger("click");

        expect(post).toHaveBeenCalledWith("/actions/FetchExtensionCommand", expect.anything());
    });

    it("shows what is installed with its count", () => {
        const installed = [{ name: "Ticket Board", line: "1.0.0 · Wren", href: "/one", isOff: false, switch: null, actions: { buttons: [], forms: [] }, menu: null }];
        const page = mount(ExtensionList, { props: { ...props, extensions: { ...list, installed } } });

        expect(page.text()).toContain("Installed 1");
        expect(page.text()).toContain("1.0.0 · Wren");
        expect(page.text()).not.toContain("Nothing yet.");
    });

    it("opens only the version of the look it asked for", async () => {
        const found = {
            state: "found" as const,
            title: "wren/ticket-board",
            text: "",
            accounts: [],
            connectHref: null,
            connectLabel: "",
            againText: "",
            href: "/version-before",
            asked: "before",
            link: "",
            choices: [],
            looksAgain: false,
        };
        const page = mount(ExtensionList, { props: { ...props, extensionFetch: found } });

        await page.get("p button").trigger("click");
        await page.setProps({ extensionFetch: { ...found } });

        expect(visit).not.toHaveBeenCalled();

        const form = post.mock.contexts.at(-1) as { asked: string };
        await page.setProps({ extensionFetch: { ...found, href: "/version-now", asked: form.asked } });

        expect(visit).toHaveBeenCalledExactlyOnceWith("/version-now");
    });

    it("says what was not found and who could not see it", () => {
        const extensionFetch = {
            state: "missing" as const,
            title: "Couldn’t find wren/ticket-board",
            text: "It is private, or the name is wrong.",
            accounts: [{ name: "mara", line: "Your GitHub account can’t see it" }],
            connectHref: "/integrations",
            connectLabel: "Connect another account",
            againText: "Or ask its owner to let mara in, then try again.",
            href: null,
            asked: null,
            link: "",
            choices: [],
            looksAgain: false,
        };
        const page = mount(ExtensionList, { props: { ...props, extensionFetch } });

        expect(page.text()).toContain("Couldn’t find wren/ticket-board");
        expect(page.text()).toContain("mara");
        expect(page.text()).toContain("Try again");
    });

    it("asks which account to use and looks again with the one pressed", async () => {
        const extensionFetch = {
            state: "choose" as const,
            title: "Which GitHub account?",
            text: null,
            accounts: [],
            connectHref: null,
            connectLabel: "",
            againText: "",
            href: null,
            asked: null,
            link: "wren/ticket-board",
            choices: [{ choice: "one", icon: "github" as never, title: "mara", line: "mara-r", href: null, dialog: null }],
            looksAgain: false,
        };
        const page = mount(ExtensionList, { props: { ...props, extensionFetch } });

        expect(page.text()).toContain("Which GitHub account?");

        await page.get("[data-setup-option]").trigger("click");

        const form = post.mock.contexts.at(-1) as { link: string; account?: string };

        expect([form.link, form.account]).toEqual(["wren/ticket-board", "one"]);
    });

    const looking = {
        state: "looking" as const,
        title: "Looking at wren/ticket-board on GitHub",
        text: null,
        accounts: [],
        connectHref: null,
        connectLabel: "",
        againText: "",
        href: null,
        asked: "press-1",
        link: "",
        choices: [],
        looksAgain: false,
    };

    function watchBeacons(): string[] {
        const sent: string[] = [];
        navigator.sendBeacon = (url, body) => sent.push(`${String(url)} ${String(body)}`) > 0;

        return sent;
    }

    const ended = ["/settings/extensions/stop-look asked=press-1"];

    it.each([
        ["leaving the page", (page: VueWrapper) => page.unmount()],
        ["closing the tab", () => window.dispatchEvent(new Event("pagehide"))],
        ["Esc in the field", (page: VueWrapper) => page.get("input").trigger("keydown", { key: "Escape" })],
        ["the cross", (page: VueWrapper) => page.get('[aria-label="Stop"]').trigger("click")],
    ])("ends a running look by %s", async (_way, leave) => {
        const sent = watchBeacons();
        const page = mount(ExtensionList, { props: { ...props, extensionFetch: looking } });

        await leave(page);

        expect(sent).toEqual(ended);
        page.unmount();
        expect(sent).toEqual(ended);
    });

    it("shows the empty field at once after the cross", async () => {
        watchBeacons();
        const page = mount(ExtensionList, { props: { ...props, extensionFetch: looking } });

        await page.get('[aria-label="Stop"]').trigger("click");

        expect(page.text()).not.toContain("Looking at");
        expect(page.find('[aria-label="Stop"]').exists()).toBe(false);
        page.unmount();
    });

    it("ends nothing when the look has its answer or its values are only read again", async () => {
        const sent = watchBeacons();
        const page = mount(ExtensionList, { props: { ...props, extensionFetch: looking } });

        await page.setProps({ extensionFetch: { ...looking } });

        expect(sent).toEqual([]);

        await page.setProps({ extensionFetch: { ...looking, state: "found" as const, href: "/version" } });
        page.unmount();

        expect(sent).toEqual([]);
    });
});
