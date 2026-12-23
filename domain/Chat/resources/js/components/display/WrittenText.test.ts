// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { composer } from "../../testing/composer";

const page: { props: Record<string, unknown> } = { props: {} };

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

const { default: WrittenText } = await import("./WrittenText.vue");

const TOKEN = "[[secret:01mabfyg1cq8b9033bh63vrr83]]";

beforeEach(() => {
    page.props = { composer: { ...composer, names: { [TOKEN]: "Build server" } } };
});

it("shows the name of a secret in the place of its token, and all other text as it was typed", () => {
    const text = mount(WrittenText, { props: { text: `Use ${TOKEN},\n  not [[this]].` } });

    expect(text.get("[data-chat-inserted]").text()).toBe("Build server");
    expect(text.element.textContent).toBe("Use Build server,\n  not [[this]].");
});

it("says so when the secret is gone", () => {
    page.props = { composer };

    expect(mount(WrittenText, { props: { text: TOKEN } }).text()).toBe("Secret not found");
});
