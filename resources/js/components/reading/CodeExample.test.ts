// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it } from "vitest";
import CodeExample from "./CodeExample.vue";

const CODES = [
    { label: "Node.js", language: "sh", code: "npm test" },
    { label: "PHP", language: "sh", code: "composer test" },
];

beforeEach(() => window.localStorage.clear());

it("shows the language the reader chose in every example that has it, and remembers it", async () => {
    const first = mount(CodeExample, { props: { codes: CODES } });
    const second = mount(CodeExample, { props: { codes: CODES } });

    expect(first.get("code").text()).toBe("npm test");

    await first.findAll("[role=tab]")[1].trigger("click");

    expect(first.get("code").text()).toBe("composer test");
    expect(second.get("code").text()).toBe("composer test");

    const later = mount(CodeExample, { props: { codes: CODES } });
    await later.vm.$nextTick();

    expect(later.get("code").text()).toBe("composer test");
});

it("names the language of a single example and offers no choice", () => {
    const example = mount(CodeExample, { props: { codes: [{ label: "JSON", language: "json", code: "{}" }] } });

    expect(example.get("figcaption").text()).toContain("JSON");
    expect(example.find("[role=tab]").exists()).toBe(false);
});
