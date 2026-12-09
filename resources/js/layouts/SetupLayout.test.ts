// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { h, nextTick, reactive, ref } from "vue";
import SetupLayout from "./SetupLayout.vue";

const page = reactive({ component: "setups/Welcome", revision: 1 });
const motion = ref<"no-preference" | "reduce">("no-preference");
const liveConnection = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));
vi.mock("@vueuse/core", () => ({ usePreferredReducedMotion: () => motion }));
vi.mock("@/composables/useLiveConnection", () => ({ useLiveConnection: liveConnection }));
vi.mock("@/composables/protectedView", async () => {
    const { ref } = await import("vue");

    return { isProtectedViewOpen: ref(true), useRecoveryGate: vi.fn() };
});

enableAutoUnmount(afterEach);

beforeEach(() => {
    page.component = "setups/Welcome";
    page.revision = 1;
    motion.value = "no-preference";
    liveConnection.mockClear();
});

afterEach(() => vi.restoreAllMocks());

const steps = [
    { component: "setups/Welcome", height: 128 },
    { component: "setups/Connect", height: 260 },
    { component: "setups/Repository", height: 400 },
    { component: "setups/LocalCommand", height: 320 },
    { component: "setups/ProjectsConnected", height: 208 },
    { component: "setups/Accounts", height: 308 },
    { component: "setups/Ready", height: 96 },
];

function showSetup() {
    return mount(SetupLayout, {
        global: { stubs: { transition: false } },
        slots: {
            default: () =>
                h("section", { "data-setup-step": "" }, [
                    h("div", {
                        "data-setup-column": page.component,
                        "data-revision": page.revision,
                    }),
                ]),
        },
    });
}

it("keeps the setup frame and animates the column from the last step's height to the next step's height", async () => {
    const animate = vi.spyOn(Element.prototype, "animate");
    vi.spyOn(Element.prototype, "getBoundingClientRect").mockImplementation(function (this: Element) {
        const component = this.getAttribute("data-setup-column");
        const height = steps.find((step) => step.component === component)?.height ?? 0;

        return new DOMRect(0, 0, 500, height);
    });
    const view = showSetup();
    const frame = view.element;
    let height = steps[0].height;

    for (const step of steps.slice(1)) {
        page.component = step.component;
        await nextTick();

        expect(view.element).toBe(frame);
        expect(animate).toHaveBeenLastCalledWith([{ height: `${height}px` }, { height: `${step.height}px` }], {
            duration: 200,
            easing: "ease-out",
        });
        height = step.height;
    }

    expect(animate).toHaveBeenCalledTimes(steps.length - 1);
    expect(liveConnection).toHaveBeenCalledTimes(1);
});

it("swaps at once with reduced motion and keeps the column on a same-step refresh", async () => {
    motion.value = "reduce";
    const animate = vi.spyOn(Element.prototype, "animate");
    const view = showSetup();

    page.component = "setups/Connect";
    await nextTick();

    expect(view.findAll("[data-setup-column]")).toHaveLength(1);
    const column = view.get("[data-setup-column]").element;
    expect(column.getAttribute("data-setup-column")).toBe(page.component);

    page.revision++;
    await nextTick();

    expect(view.get("[data-setup-column]").element).toBe(column);
    expect(column.getAttribute("data-revision")).toBe(String(page.revision));
    expect(animate).not.toHaveBeenCalled();
});
