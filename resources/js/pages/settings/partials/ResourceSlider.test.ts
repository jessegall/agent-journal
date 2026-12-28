// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ResourceSlider from "./ResourceSlider.vue";
import { NO_LIMIT, wholeNumberIn } from "./resourceDivision";

function sliderAt(chosen: number | null, endsWithoutLimit = false) {
    return mount(ResourceSlider, {
        props: {
            modelValue: chosen,
            label: "Processes",
            stops: [1, 2, 3, 4],
            calculated: 2,
            write: String,
            writeCalculated: String,
            writeNumber: String,
            read: wholeNumberIn,
            endsWithoutLimit,
        },
    });
}

async function type(slider: ReturnType<typeof sliderAt>, text: string): Promise<void> {
    await slider.get("[data-resource-number]").trigger("click");
    await slider.get("[data-resource-field]").setValue(text);
    await slider.get("[data-resource-field]").trigger("keydown", { key: "Enter" });
}

describe("ResourceSlider", () => {
    it("takes any number that is typed, also past the end of the slider", async () => {
        const slider = sliderAt(null);

        await type(slider, "25");

        expect(slider.emitted("update:modelValue")).toEqual([[25]]);
    });

    it("warns past its end with what is advised, and stretches the slider to the number", () => {
        const slider = sliderAt(25);

        expect(slider.get("[data-resource-number]").text()).toBe("25");
        expect(slider.get("[data-resource-over]").text()).toContain("4");
        expect(slider.get('input[type="range"]').attributes("max")).toBe("4");
        expect(slider.find("[data-slider-over]").exists()).toBe(true);
    });

    it("ends one stop further at no limit, and warns there with what is advised", async () => {
        const slider = sliderAt(3, true);
        const track = slider.get('input[type="range"]');

        expect(track.attributes("max")).toBe("4");

        await track.setValue("4");

        expect(slider.emitted("update:modelValue")).toEqual([[NO_LIMIT]]);

        const unlimited = sliderAt(NO_LIMIT, true);

        expect(unlimited.get("[data-resource-number]").text()).toBe("No limit");
        expect(unlimited.get("[data-resource-over]").text()).toContain("4");
        expect((unlimited.get('input[type="range"]').element as HTMLInputElement).value).toBe("4");
    });

    it("warns of nothing within the slider, and leaves the number for words that are none", async () => {
        const slider = sliderAt(3);

        expect(slider.find("[data-resource-over]").exists()).toBe(false);

        await type(slider, "many");

        expect(slider.emitted("update:modelValue")).toBeUndefined();
    });

    it("stays a field once it is emptied, so another number can be typed", async () => {
        const slider = sliderAt(3);

        await slider.get("[data-resource-number]").trigger("click");
        await slider.get("[data-resource-field]").setValue("");
        await slider.get("[data-resource-field]").setValue("4");
        await slider.get("[data-resource-field]").trigger("keydown", { key: "Enter" });

        expect(slider.emitted("update:modelValue")).toEqual([[4]]);
    });

    it("leaves the number with Escape", async () => {
        const slider = sliderAt(3);

        await slider.get("[data-resource-number]").trigger("click");
        await slider.get("[data-resource-field]").setValue("9");
        await slider.get("[data-resource-field]").trigger("keydown", { key: "Escape" });

        expect(slider.emitted("update:modelValue")).toBeUndefined();
        expect(slider.get("[data-resource-number]").text()).toBe("3");
    });
});
