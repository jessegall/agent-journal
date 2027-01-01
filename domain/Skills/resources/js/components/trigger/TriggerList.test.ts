// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type { SkillTriggerRowData, SkillTriggersData } from "@generated/types/skills";
import TriggerList from "./TriggerList.vue";
import { shownToasts } from "@shared/toasts";
import TriggerRow from "./TriggerRow.vue";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (...args: unknown[]) => post(...args), reload: vi.fn() },
    usePage: () => ({ props: {} }),
}));

function row(words: string, more: Partial<SkillTriggerRowData> = {}): SkillTriggerRowData {
    return {
        key: "message.word",
        label: "Message contains",
        icon: "speech",
        chips: [{ text: words, isCode: false }],
        row: { key: "message.word", words: [words] },
        isBuiltIn: false,
        isAvailable: true,
        onlyFor: null,
        ...more,
    };
}

function mounted(more: Partial<SkillTriggersData> = {}) {
    const triggers: SkillTriggersData = {
        rows: [row("transcript", { isBuiltIn: true }), row("memo", { onlyFor: "Rowan Pike" })],
        original: [],
        version: 3,
        isAtStart: false,
        saveHref: "/save",
        restoreHref: null,
        undoHref: null,
        ...more,
    };

    return mount(TriggerList, { props: { triggers } });
}

beforeEach(() => post.mockClear());

it("shows each trigger with its values, the built-in mark and whose it is", () => {
    const list = mounted();

    expect(list.findAll("[data-trigger-chip]").map((chip) => chip.text())).toEqual(["transcript", "memo"]);
    expect(list.text()).toContain("Built-in");
    expect(list.text()).toContain("Only Rowan Pike");
});

it("shares an agent's row by saving it without its agent", async () => {
    const list = mounted({
        rows: [row("memo", { onlyFor: "Rowan Pike", row: { key: "message.word", words: ["memo"], onlyFor: "a" } })],
    });

    await list.get("[data-trigger-share]").trigger("click");

    expect(post.mock.calls[0][1]).toEqual({
        triggers: [{ key: "message.word", words: ["memo"] }],
        triggerVersion: 3,
    });
});

it("offers no changes while the skill cannot be changed", () => {
    const list = mounted({ saveHref: null });

    expect(list.find("[data-trigger-add]").exists()).toBe(false);
    expect(list.find("[data-trigger-share]").exists()).toBe(false);
});

it("offers Undo after a removal, which saves the rows as they were", async () => {
    const list = mounted();

    shownToasts.value = [];
    list.findAllComponents(TriggerRow)[0].vm.$emit("remove");
    post.mock.calls[0][2].onSuccess();
    shownToasts.value[0].action?.run();

    expect(post.mock.calls[1][1].triggers).toEqual(
        mounted()
            .props("triggers")
            .rows.map((shown) => shown.row),
    );
});
