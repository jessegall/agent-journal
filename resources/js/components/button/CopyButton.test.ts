// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import CopyButton from "./CopyButton.vue";
import Icon from "@components/icon/Icon.vue";

const writeText = vi.fn<(text: string) => Promise<void>>();

enableAutoUnmount(afterEach);

function button() {
    return mount(CopyButton, { props: { text: "some code", label: "Copy the code" } });
}

describe("CopyButton", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        writeText.mockReset();
        vi.stubGlobal("navigator", { clipboard: { writeText } });
    });

    afterEach(() => {
        vi.unstubAllGlobals();
        vi.useRealTimers();
    });

    it("shows a check and Copied for two seconds after the clipboard accepts the text", async () => {
        writeText.mockResolvedValue(undefined);
        const view = button();
        await view.get("button").trigger("click");
        await flushPromises();

        expect(writeText).toHaveBeenCalledWith("some code");
        expect(view.get("button").text()).toBe("Copied");
        expect(view.getComponent(Icon).props("name")).toBe("tick");
        expect(view.get('[role="status"]').text()).toBe("Copied");

        await vi.advanceTimersByTimeAsync(1999);
        expect(view.get("button").text()).toBe("Copied");
        await vi.advanceTimersByTimeAsync(1);
        expect(view.get("button").text()).toBe("Copy");
        expect(view.getComponent(Icon).props("name")).toBe("copy");
    });

    it("announces refusal and returns to Copy", async () => {
        writeText.mockRejectedValue(new Error("denied"));
        const view = button();
        await view.get("button").trigger("click");
        await flushPromises();

        expect(view.get("button").text()).toBe("Not copied");
        expect(view.getComponent(Icon).props("name")).toBe("alert");
        expect(view.emitted("refused")).toHaveLength(1);

        await vi.advanceTimersByTimeAsync(2000);
        expect(view.get("button").text()).toBe("Copy");
        expect(view.get('[role="status"]').text()).toBe("");
    });
});
