// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import Button from "./Button.vue";

it("gives a solid danger action its background and legible text", () => {
    const button = mount(Button, { props: { variant: "danger-solid" }, slots: { default: "Reset" } });

    expect(button.classes()).toEqual(expect.arrayContaining(["border-danger", "bg-danger", "text-on-danger"]));
});

it("opens another site's address in a new tab as a plain link", () => {
    const button = mount(Button, {
        props: { href: "https://auth.openai.com/codex/device" },
        slots: { default: "Open" },
    });

    expect(button.element.tagName).toBe("A");
    expect(button.attributes("target")).toBe("_blank");
    expect(button.attributes("rel")).toBe("noopener noreferrer");
});

it("keeps a full address of the journal itself in the app, not a new tab", () => {
    const href = `${window.location.origin}/threads/new`;
    const button = mount(Button, { props: { href }, slots: { default: "New thread" } });

    expect(button.attributes("target")).toBeUndefined();
});

it("is a card that fills its width and lays out its own content", () => {
    const button = mount(Button, { props: { variant: "card" }, slots: { default: "<b>Claude</b>" } });

    expect(button.classes()).toContain("w-full");
    expect(button.element.firstElementChild?.tagName).toBe("B");
});
