// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { nextTick, ref } from "vue";

const stage = ref<"connecting" | "subscribed" | "refused">("subscribed");
const retry = vi.fn();

vi.mock("@/composables/useLiveConnection", () => ({ liveStage: stage, retryLiveConnection: retry }));
vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => ({ props: { shell: { reconnecting: "Reconnecting", retry: "Try again" } } }),
}));

const { default: ReconnectingBand } = await import("@components/shell/ReconnectingBand.vue");

describe("ReconnectingBand", () => {
    it("shows across the top only while the live connection is lost, and connects again on request", async () => {
        const view = mount(ReconnectingBand);

        expect(view.find("[data-reconnecting-band]").exists()).toBe(false);

        stage.value = "refused";
        await nextTick();
        await view.get("[data-reconnecting-band] a, [data-reconnecting-band] button").trigger("click");

        expect(view.get("[data-reconnecting-band]").text()).toContain("Reconnecting");
        expect(view.get("[data-top-band]").classes()).toContain("border-t-tone-warn");
        expect(retry).toHaveBeenCalledOnce();
    });
});
