// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { ChatNoticeData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({ router: { on: () => () => undefined }, usePage: () => ({ props: {} }) }));

const { default: ChatNoticeBar } = await import("./ChatNoticeBar.vue");
const { clockTime } = await import("@shared/format");

it("writes the time of its line in the viewer's clock", () => {
    const since = new Date().toISOString();
    const notice: ChatNoticeData = {
        text: "Not responding since :since",
        since,
        detail: null,
        command: null,
        action: null,
        refusal: null,
        isBusy: false,
        blocker: null,
        choice: null,
    };

    const bar = mount(ChatNoticeBar, { props: { notice } });

    expect(bar.text()).toContain(`Not responding since ${clockTime(since)}`);
});
