// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";

vi.mock("@inertiajs/vue3", () => ({ router: { post: vi.fn(), reload: vi.fn() }, usePage: () => ({ props: {} }) }));

const { default: ReleaseReview } = await import("./ReleaseReview.vue");

function copy(manifest = "first") {
    const file = (position: number) => ({
        position,
        caption: "Home",
        frame: { address: `/artifact-screens/releases/1/${position}`, title: "Home", width: 390, height: 844 },
        fileHref: `/artifacts/1/releases/1/screens/${position}/file`,
    });

    return { id: "1", title: "Checkout", manifest, holdsSystem: false, labelsHref: "/labels", files: [file(1), file(2)] };
}

function mounted() {
    return mount(ReleaseReview, { props: { copy: copy() } as never });
}

describe("The review of a frozen copy", () => {
    it("is reviewed only once every frame opened", async () => {
        const review = mounted();
        const frames = review.findAll("iframe");

        await frames[0].trigger("load");

        expect(review.emitted("reviewed")?.at(-1)).toEqual([null]);
        expect(review.find("[data-release-progress]").text()).toContain("1");

        await frames[1].trigger("load");

        expect(review.emitted("reviewed")?.at(-1)).toEqual(["first"]);
    });

    it("starts again after an edit", async () => {
        const review = mounted();

        for (const frame of review.findAll("iframe")) await frame.trigger("load");

        await review.find("[data-release-title]").setValue("Payments");

        expect(review.emitted("reviewed")?.at(-1)).toEqual([null]);

        await review.setProps({ copy: copy("second") } as never);
        await nextTick();

        expect(review.emitted("reviewed")?.at(-1)).toEqual([null]);
        expect(review.find("[data-release-progress]").text()).toContain("0");
    });

    it("says when a design system goes with it", async () => {
        const review = mounted();

        expect(review.find("[data-release-system]").exists()).toBe(false);

        await review.setProps({ copy: { ...copy(), holdsSystem: true } } as never);

        expect(review.find("[data-release-system]").exists()).toBe(true);
    });
});
