// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    router: { on: () => () => undefined },
    usePage: () => ({ props: {} }),
}));

const { default: DecidingReader } = await import("./DecidingReader.vue");

describe("DecidingReader", () => {
    it("shows the decision in the main column of the reader", () => {
        const shown = shallowMount(DecidingReader, {
            props: { reader: {} } as never,
            slots: { default: "<p data-decision>Approve</p>" },
            global: {
                stubs: {
                    RecordReader: { template: "<main><slot name='main' /></main>" },
                },
            },
        });

        expect(shown.get("main [data-decision]").text()).toBe("Approve");
    });
});
