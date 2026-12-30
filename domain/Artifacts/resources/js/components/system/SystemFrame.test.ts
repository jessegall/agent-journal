// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { nextTick, ref } from "vue";

const isInSight = ref(false);

vi.mock("@vueuse/core", async (original) => ({
    ...(await original<typeof import("@vueuse/core")>()),
    useElementVisibility: () => isInSight,
}));

const { default: SystemFrame } = await import("./SystemFrame.vue");

const frame = { address: "/artifact-screens/1?part=drawing", title: "Button", width: 520, height: 292 };

describe("The drawing of a component", () => {
    it("gets its frame only once it has been in sight, and keeps it", async () => {
        const shown = mount(SystemFrame, { props: { frame }, global: { stubs: { ScreenFrame: true } } });

        expect(shown.findComponent({ name: "ScreenFrame" }).exists()).toBe(false);

        isInSight.value = true;
        await nextTick();
        isInSight.value = false;
        await nextTick();

        expect(shown.findComponent({ name: "ScreenFrame" }).exists()).toBe(true);
    });
});
