// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import VersionList from "@components/editor/VersionList.vue";
import type { EditorVersionData } from "@generated/types/core";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" } }));

const version: EditorVersionData = {
    key: "1",
    name: "Ada",
    time: "2026-12-29T09:00:00+00:00",
    href: "/versions/1",
    isShown: false,
    detail: null,
    change: null,
};

describe("VersionList", () => {
    it("says what changed under the name, whole on resting on it, with the time beside the name", () => {
        const change = "Moved the <b>total</b> up.";
        const list = mount(VersionList, { props: { versions: [{ ...version, change }] } });

        expect(list.get(`[title="${change}"]`).text()).toBe(change);
        expect(list.find("[data-version-time]").exists()).toBe(true);
    });

    it("shows a version without words about its change by its name and time alone", () => {
        const list = mount(VersionList, { props: { versions: [version] } });

        expect(list.find("[title]").exists()).toBe(false);
        expect(list.find("[data-version-time]").exists()).toBe(false);
        expect(list.text()).toContain("Ada");
    });
});
