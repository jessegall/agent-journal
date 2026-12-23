// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import CommandOutput from "./CommandOutput.vue";

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

describe("CommandOutput", () => {
    it("shows what was printed as plain text, and the empty line while nothing was", () => {
        const printed = mount(CommandOutput, { props: { text: "<b>ok</b>", emptyText: "Nothing printed yet." } });
        const empty = mount(CommandOutput, { props: { text: "", emptyText: "Nothing printed yet." } });

        expect(printed.get("[data-command-output]").text()).toBe("<b>ok</b>");
        expect(printed.find("b").exists()).toBe(false);
        expect(empty.get("[data-command-output-empty]").text()).toBe("Nothing printed yet.");
    });
});
