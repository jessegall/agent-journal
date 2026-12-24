// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import QuietSelect from "@components/form/QuietSelect.vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ProjectPluginReviewFormData } from "@generated/types/plugins";

const send = vi.fn();

vi.mock("../composables/pluginSend", () => ({ usePluginSend: () => send }));

const { default: PluginReviewConsent } = await import("./PluginReviewConsent.vue");

const choices = (...values: string[]) => values.map((value) => ({ value, label: value }));

const review: ProjectPluginReviewFormData = {
    isAllowed: false,
    href: "/actions/review",
    account: "work",
    model: "large",
    effort: "low",
    time: "15",
    accounts: [
        {
            value: "work",
            label: "Work",
            models: choices("large", "small"),
            efforts: choices("low", "high"),
            model: "large",
            effort: "low",
        },
        {
            value: "home",
            label: "Home",
            models: choices("other"),
            efforts: choices("medium"),
            model: "other",
            effort: "medium",
        },
    ],
    times: choices("5", "15", "30"),
};

function choose(shown: ReturnType<typeof mount>, key: string, value: string): void {
    const lines = shown.findAllComponents(QuietSelect);

    lines.find((line) => line.attributes("data-plugin-review-choice") === key)?.vm.$emit("update:modelValue", value);
}

describe("PluginReviewConsent", () => {
    beforeEach(() => send.mockClear());

    it("keeps a choice until the switch is on, then sends all of it", async () => {
        const shown = mount(PluginReviewConsent, { props: { review } });

        choose(shown, "account", "home");
        choose(shown, "time", "5");

        expect(send).not.toHaveBeenCalled();

        await shown.get("[data-plugin-review]").trigger("click");

        expect(send).toHaveBeenCalledWith("/actions/review", {
            isAllowed: true,
            account: "home",
            model: "other",
            effort: "medium",
            time: "5",
        });
    });

    it("saves a choice at once while reviews are on", () => {
        const shown = mount(PluginReviewConsent, { props: { review: { ...review, isAllowed: true } } });

        choose(shown, "model", "small");

        expect(send).toHaveBeenCalledWith(
            "/actions/review",
            expect.objectContaining({ model: "small", account: "work" }),
        );
    });
});
