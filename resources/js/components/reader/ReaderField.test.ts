// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: { shell } }) }));

const { default: ReaderField } = await import("./ReaderField.vue");

describe("ReaderField", () => {
    it("offers to copy only a value to use elsewhere", () => {
        const plain = mount(ReaderField, { props: { field: { label: "Status", value: "open", isCopyable: false } } });
        const copyable = mount(ReaderField, { props: { field: { label: "Run", value: "journal", isCopyable: true } } });

        expect(plain.get("dd").text()).toBe("open");
        expect(plain.find("button").exists()).toBe(false);
        expect(copyable.get("dt").text()).toBe("Run");
        expect(copyable.get("code").text()).toBe("journal");
        expect(copyable.find("button").exists()).toBe(true);
    });
});
