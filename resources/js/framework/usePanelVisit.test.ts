// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { effectScope, reactive, ref } from "vue";

type Visit = {
    only: string[];
    onCancelToken: (token: { cancel: () => void }) => void;
    onSuccess: () => void;
    onHttpException: (response: { status: number }) => boolean;
    onNetworkError: () => boolean;
    onFinish: () => void;
    cancelled: boolean;
};

const visits: Visit[] = [];
const props = reactive<Record<string, unknown>>({});
const generation = ref(0);

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: Visit) => {
            const visit = { ...options, cancelled: false };
            options.onCancelToken({ cancel: () => (visit.cancelled = true) });
            visits.push(visit);
        },
        replaceProp: (key: string, value: unknown) => (props[key] = value),
    },
}));

vi.mock("@/composables/protectedView", () => ({
    protectedViewGeneration: generation,
    trackProtectedRead: () => () => undefined,
}));

const { PanelGroupOverlap, usePanelVisit } = await import("./usePanelVisit");

// A handle mounted in its own scope, as a component would mount it.
function mounted(keys: string[]) {
    const scope = effectScope();
    const handle = scope.run(() => usePanelVisit(keys))!;

    return { handle, dispose: () => scope.stop() };
}

describe("usePanelVisit", () => {
    const disposers: Array<() => void> = [];

    beforeEach(() => {
        disposers.splice(0).forEach((dispose) => dispose());
        visits.length = 0;
        for (const key of Object.keys(props)) delete props[key];
    });

    function mount(keys: string[]) {
        const panel = mounted(keys);
        disposers.push(panel.dispose);

        return panel;
    }

    it("reopening a panel cancels the first read and shows only the current one", () => {
        const { handle } = mount(["detail"]);

        handle.open();
        const first = visits[0];
        handle.close();
        handle.open();
        const second = visits[1];
        first.onSuccess();

        expect(first.cancelled).toBe(true);
        expect(handle.state.value).toBe("loading");

        props.detail = "current";
        second.onSuccess();

        expect(second.only).toEqual(["detail"]);
        expect(handle.state.value).toBe("shown");
        expect(props.detail).toBe("current");
    });

    it("opening another panel leaves the first panel and the page's errors as they are", () => {
        const a = mount(["detail"]).handle;
        const b = mount(["accounts"]).handle;
        props.errors = { name: "Required." };

        a.open();
        props.detail = "shown";
        visits[0].onSuccess();
        b.open();

        expect(visits[0].cancelled).toBe(false);
        expect(props.detail).toBe("shown");
        expect(a.state.value).toBe("shown");
        expect(props.errors).toEqual({ name: "Required." });
    });

    it("refuses an overlapping group without touching either group", () => {
        const first = mount(["a", "b"]).handle;
        const second = mount(["b", "c"]).handle;
        props.c = "kept";

        first.open();

        expect(() => second.open()).toThrow(PanelGroupOverlap);
        expect(visits).toHaveLength(1);
        expect(visits[0].cancelled).toBe(false);
        expect(first.state.value).toBe("loading");
        expect(second.state.value).toBe("closed");
        expect(props.c).toBe("kept");
    });

    it("disposing a handle cancels its read and clears only its keys", () => {
        const panel = mount(["a", "b"]);
        props.other = "kept";

        panel.handle.open();
        props.a = "value";
        panel.dispose();

        expect(visits[0].cancelled).toBe(true);
        expect(props.a).toBeUndefined();
        expect(props.other).toBe("kept");
    });

    it("a reply that arrives after the panel closed changes nothing", () => {
        const { handle } = mount(["detail"]);

        handle.open();
        handle.close();
        visits[0].onSuccess();
        visits[0].onNetworkError();

        expect(handle.state.value).toBe("closed");
    });

    it("shows a refusal as unavailable and a lost read as one to retry", () => {
        const { handle } = mount(["detail"]);

        handle.open();
        visits[0].onHttpException({ status: 403 });
        expect(handle.state.value).toBe("unavailable");

        handle.retry();
        visits[1].onNetworkError();
        expect(handle.state.value).toBe("failed");
    });
});
