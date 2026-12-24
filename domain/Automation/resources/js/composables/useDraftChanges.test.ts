// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";
import type { AutomationDraftData } from "@generated/types/automation";
import { TYPING_PAUSE } from "@shared/savedChange";

type Visit = {
    onSuccess: (page: object) => void;
    onError: (errors: Record<string, string>) => void;
    onFinish: () => void;
};

const posts: { data: unknown; visit: Visit }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (_href: string, data: unknown, visit: Visit) => posts.push({ data, visit }) },
}));

const { useDraftChanges } = await import("./useDraftChanges");

function draftWith(fields: object): AutomationDraftData {
    return {
        title: null,
        limit: null,
        trigger: {},
        actionKey: null,
        actionInput: {},
        integrations: [],
        ...fields,
    } as never;
}

function hosted(fields: object = {}) {
    const draft = ref(draftWith(fields));
    let changes!: ReturnType<typeof useDraftChanges>;

    const wrapper = mount(
        defineComponent({
            setup() {
                changes = useDraftChanges(() => draft.value);

                return () => h("div");
            },
        }),
    );

    return { draft, changes, wrapper };
}

describe("the changes of a draft", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        posts.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("sends a choice at once, with only its own field", () => {
        const { changes } = hosted({ title: "Stand-up" });

        changes.change({ limit: "hourly" });

        expect(posts.map(({ data }) => data)).toEqual([{ fields: { limit: "hourly" } }]);
    });

    it("sends words once their writer rests", () => {
        const { changes } = hosted();

        changes.type({ title: "Sta" });
        changes.type({ title: "Stand-up" });
        expect(posts).toHaveLength(0);

        vi.advanceTimersByTime(TYPING_PAUSE);
        expect(posts.map(({ data }) => data)).toEqual([{ fields: { title: "Stand-up" } }]);
    });

    it("shows what somebody else filled in beside what is still to be saved", () => {
        const { draft, changes } = hosted();

        changes.type({ title: "Stand-up" });
        draft.value = draftWith({ actionKey: "chat.send_message" });

        expect(changes.fields.value).toMatchObject({ title: "Stand-up", action: { key: "chat.send_message" } });
        expect(changes.isUnsaved.value).toBe(true);
    });

    it("takes what is typed during a save along in the next one", () => {
        const { changes } = hosted();

        changes.change({ title: "One" });
        changes.change({ title: "Two" });
        changes.change({ limit: "daily" });
        posts[0]!.visit.onSuccess({});
        posts[0]!.visit.onFinish();

        expect(posts.map(({ data }) => data)).toEqual([
            { fields: { title: "One" } },
            { fields: { title: "Two", limit: "daily" } },
        ]);
    });

    it("keeps what was refused in its field and says why", () => {
        const { changes } = hosted({ title: "Stand-up" });

        changes.change({ title: "Too long" });
        posts[0]!.visit.onError({ title: "Too long." });
        posts[0]!.visit.onFinish();

        expect(changes.fields.value.title).toBe("Too long");
        expect(changes.refusals.value).toEqual({ form: "Too long." });
        expect(changes.hasFailed.value).toBe(true);
    });

    it("sends what the server never got again", () => {
        const { changes } = hosted();

        changes.change({ title: "One" });
        posts[0]!.visit.onFinish();
        expect(changes.hasFailed.value).toBe(true);

        changes.save();
        posts[1]!.visit.onSuccess({});
        posts[1]!.visit.onFinish();
        expect(posts[1]!.data).toEqual({ fields: { title: "One" } });
        expect(changes.hasFailed.value).toBe(false);
    });

    it("saves what is left when its page closes", () => {
        const { changes, wrapper } = hosted();

        changes.type({ title: "Stand-up" });
        wrapper.unmount();

        expect(posts.map(({ data }) => data)).toEqual([{ fields: { title: "Stand-up" } }]);
    });
});
