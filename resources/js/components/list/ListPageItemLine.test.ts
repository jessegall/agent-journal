// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: {} }) }));

vi.mock("@shared/translate", () => ({
    translate: (key: string, values: { time: string; line: string }) => `${key} ${values.time} ${values.line}`,
}));

const { default: ListPageItemLine } = await import("./ListPageItemLine.vue");
const { clockTime } = await import("@shared/format");
const { listRow } = await import("@shared/testing/made");

it("writes the time since when its line holds in the viewer's clock", () => {
    const lineSince = new Date().toISOString();
    const item = listRow({ line: "2 messages queued", lineSince });

    const line = mount(ListPageItemLine, { props: { item } });

    expect(line.text()).toContain(`${clockTime(lineSince)} 2 messages queued`);
});
