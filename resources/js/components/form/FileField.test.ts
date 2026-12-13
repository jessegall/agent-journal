// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import FileField from "@components/form/FileField.vue";

it("takes every file chosen", async () => {
    const view = mount(FileField, { props: { label: "Files", accepted: ".md", modelValue: [] } });
    const input = view.get("[data-file-field]");
    const files = [new File(["# Tone"], "tone.md"), new File(["# Voice"], "voice.md")];

    Object.defineProperty(input.element, "files", { value: files });
    await input.trigger("change");

    expect(input.attributes("accept")).toBe(".md");
    expect(view.emitted("update:modelValue")?.at(-1)).toEqual([files]);
});
