// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import BaseButton from "./BaseButton.vue";
import PrimaryButton from "./PrimaryButton.vue";

it("opens another site's address in a new tab as a plain link", () => {
    const button = mount(BaseButton, {
        props: { href: "https://auth.openai.com/codex/device" },
        slots: { default: "Open" },
    });

    expect(button.element.tagName).toBe("A");
    expect(button.attributes("target")).toBe("_blank");
    expect(button.attributes("rel")).toBe("noopener noreferrer");
});

it("keeps a full address of the journal itself in the app, not a new tab", () => {
    const href = `${window.location.origin}/threads/new`;
    const button = mount(BaseButton, { props: { href }, slots: { default: "New thread" } });

    expect(button.attributes("target")).toBeUndefined();
});

it("takes no second press while it is pending, and shows its spinner", () => {
    const button = mount(PrimaryButton, { props: { pending: true }, slots: { default: "Save" } });

    expect(button.attributes()).toMatchObject({ type: "button", disabled: "", "aria-busy": "true" });
    expect(button.find("span").classes()).toContain("invisible");
});

it("saves the file at an address of the journal as a plain link", () => {
    const href = `${window.location.origin}/instructions/01abc/download`;
    const button = mount(BaseButton, { props: { href, download: true }, slots: { default: "Download" } });

    expect(button.element.tagName).toBe("A");
    expect(button.attributes("download")).toBeDefined();
    expect(button.attributes("target")).toBeUndefined();
});

it("downloads a file from a framed button as a plain link, never a page visit", () => {
    const button = mount(PrimaryButton, {
        props: { href: "/files/u1", download: true },
        slots: { default: "Download" },
    });

    expect(button.element.tagName).toBe("A");
    expect(button.attributes("download")).toBeDefined();
});
