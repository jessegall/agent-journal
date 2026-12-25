// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { ChangeRequest } from "./savedChange";

type Visit = {
    async: boolean;
    only: string[];
    onSuccess: (page: { flash: unknown }) => void;
    onError: (errors: Record<string, string>) => void;
    onFinish: () => void;
};

const posts: { href: string; data: unknown; visit: Visit }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { post: (href: string, data: unknown, visit: Visit) => posts.push({ href, data, visit }) },
}));

const { SAVED_SHOWN_FOR, createChangeQueue, useSaveStatus } = await import("./savedChange");

function hostedStatus(): ReturnType<typeof useSaveStatus> {
    let shown!: ReturnType<typeof useSaveStatus>;

    mount(
        defineComponent({
            setup() {
                shown = useSaveStatus();

                return () => h("div");
            },
        }),
    );

    return shown;
}

function changeOf(request: () => ChangeRequest, isTaken = true) {
    const { status, show } = hostedStatus();
    const refuse = vi.fn();

    return { status, refuse, change: { request, show, refuse, take: () => isTaken } };
}

function requestOf(name: string): ChangeRequest {
    return { href: "/names", data: { name }, only: ["name"] };
}

describe("changes that are saved at once", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        posts.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("sends a change beside what else the page does and shows it saved for a moment", () => {
        const { status, change } = changeOf(() => requestOf("one"));

        createChangeQueue()(change);

        expect(posts[0]).toMatchObject({
            href: "/names",
            data: { name: "one" },
            visit: { async: true, only: ["name"] },
        });
        expect(status.value).toBe("saving");

        posts[0]!.visit.onSuccess({ flash: {} });
        posts[0]!.visit.onFinish();
        expect(status.value).toBe("saved");

        vi.advanceTimersByTime(SAVED_SHOWN_FOR);
        expect(status.value).toBe("idle");
    });

    it("holds a second change until the first is done, and reads what it sends only then", () => {
        const queue = createChangeQueue();
        const first = changeOf(() => requestOf("one"));
        let name = "two";
        const second = changeOf(() => requestOf(name));

        queue(first.change);
        queue(second.change);

        expect(posts).toHaveLength(1);
        expect(second.status.value).toBe("saving");

        name = "three";
        posts[0]!.visit.onSuccess({ flash: {} });
        posts[0]!.visit.onFinish();

        expect(posts[1]!.data).toEqual({ name: "three" });
        expect(first.status.value).toBe("saved");
        expect(second.status.value).toBe("saving");
    });

    it("gives the reason of a refused change, shows no Saved, and goes on with the next", () => {
        const queue = createChangeQueue();
        const refused = changeOf(() => requestOf(""));

        queue(refused.change);
        queue(changeOf(() => requestOf("two")).change);
        posts[0]!.visit.onError({ name: "The name is required." });
        posts[0]!.visit.onFinish();

        expect(refused.refuse).toHaveBeenCalledExactlyOnceWith("The name is required.");
        expect(refused.status.value).toBe("idle");
        expect(posts).toHaveLength(2);
    });

    it("shows no Saved when the page that came back refuses it, nor when no page came back", () => {
        const queue = createChangeQueue();
        const refused = changeOf(() => requestOf("one"), false);
        const lost = changeOf(() => requestOf("two"));

        queue(refused.change);
        queue(lost.change);
        posts[0]!.visit.onSuccess({ flash: {} });
        posts[0]!.visit.onFinish();
        posts[1]!.visit.onFinish();

        expect([refused.status.value, lost.status.value]).toEqual(["idle", "idle"]);
    });
});
