// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { expect, it, vi } from "vitest";
import { nextTick, ref } from "vue";
import { visitWhen } from "@shared/visitWhen";

vi.mock("@inertiajs/vue3", () => ({ router: { visit: vi.fn() } }));

it("visits the address once, as soon as the condition holds", async () => {
    const isLinked = ref(false);
    visitWhen(
        () => isLinked.value,
        () => "/setup/connected",
    );

    expect(router.visit).not.toHaveBeenCalled();

    isLinked.value = true;
    await nextTick();

    expect(router.visit).toHaveBeenCalledWith("/setup/connected");

    isLinked.value = false;
    await nextTick();
    isLinked.value = true;
    await nextTick();

    expect(router.visit).toHaveBeenCalledTimes(1);
});
