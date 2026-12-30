// @vitest-environment happy-dom
import type { RecordParts } from "@components/reader/shownRecord";
import { shallowMount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { RecordReaderData } from "@generated/types/core";
import type { ProjectPageData } from "@generated/types/projects";

const poll = { start: vi.fn(), stop: vi.fn() };
const usePoll = vi.fn((..._asked: unknown[]) => poll);
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ url: "/projects/1", props: {} }), usePoll, router: { reload } }));

const { default: ProjectReader } = await import("./ProjectReader.vue");

const reader = { title: "Bike shop" } as unknown as RecordReaderData;

function sectionsOf(hasWatchedComputer: boolean): ProjectPageData {
    return {
        notices: [],
        ways: [],
        tabs: [],
        moments: [],
        fields: [],
        removal: {},
        hasWatchedComputer,
    } as unknown as ProjectPageData;
}

function readerOf(hasWatchedComputer: boolean) {
    return shallowMount(ProjectReader, {
        props: {
            ...({} as RecordParts),
            reader,
            sections: sectionsOf(hasWatchedComputer),
            isMachineOnline: true,
            copySettings: null,
        },
    });
}

describe("ProjectReader", () => {
    beforeEach(() => vi.clearAllMocks());

    it("asks again only whether the computer is there, and reads the sections once that changed", async () => {
        const shown = readerOf(true);

        expect(usePoll.mock.calls[0][1]).toEqual({ only: ["isMachineOnline"] });
        expect(poll.start).toHaveBeenCalledOnce();
        expect(reload).not.toHaveBeenCalled();

        await shown.setProps({ isMachineOnline: false });

        expect(reload).toHaveBeenCalledExactlyOnceWith({ preserveErrors: true, only: ["sections"] });
    });

    it("asks nothing for a project on no computer", () => {
        readerOf(false);

        expect(poll.start).not.toHaveBeenCalled();
    });
});
