// @vitest-environment happy-dom
import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";

const page = reactive({ props: { viewer: { id: "one", type: "owner" }, selectedProject: "alpha" as string | null } });
vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

const { scopedHistoryKey, useHistoryScope } = await import("./scopedHistoryKey");

const scope = { viewer: "one", authority: "owner", project: "alpha" };

describe("scopedHistoryKey", () => {
    it("differs per viewer, authority, project, field and part", () => {
        const keys = [
            scopedHistoryKey(scope, "dock", "folder", "left"),
            scopedHistoryKey({ ...scope, viewer: "two" }, "dock", "folder", "left"),
            scopedHistoryKey({ ...scope, authority: "guest" }, "dock", "folder", "left"),
            scopedHistoryKey({ ...scope, project: "beta" }, "dock", "folder", "left"),
            scopedHistoryKey(scope, "wait-focus", "folder", "left"),
            scopedHistoryKey(scope, "dock", "other", "left"),
            scopedHistoryKey(scope, "dock", "folder", "right"),
        ];

        expect(new Set(keys).size).toBe(keys.length);
    });

    it("does not let two parts run together into one", () => {
        expect(scopedHistoryKey(scope, "dock", "a", "bc")).not.toBe(scopedHistoryKey(scope, "dock", "ab", "c"));
    });

    it("reads the scope from the page and follows a switch", () => {
        const current = useHistoryScope();

        expect(current.value).toEqual(scope);

        page.props.selectedProject = null;
        page.props.viewer = { id: "two", type: "folder-member" };

        expect(current.value).toEqual({ viewer: "two", authority: "folder-member", project: null });
    });
});
