// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive, ref, type Ref } from "vue";
import { recordCardOpenKey } from "@shared/recordCardOpen";
import type { ArtifactCardData, ArtifactPreviewPageData } from "@generated/types/artifacts";

const page = reactive<{ props: { artifactPreviews: Record<string, ArtifactPreviewPageData> }; url: string }>({
    props: { artifactPreviews: {} },
    url: "/chat",
});
const asked: string[][] = [];
const dropped: string[][] = [];

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => page,
}));
vi.mock("@shared/automaticRequests", () => ({
    reloadAutomatically: ({ only, onSuccess, onFinish }: Record<string, any>) => {
        asked.push(only);

        for (const name of only as string[]) {
            const key = name.split(".")[1]!;
            page.props.artifactPreviews = { ...page.props.artifactPreviews, [key]: pageFrom(key) };
        }

        onSuccess();
        onFinish();
    },
}));
vi.mock("@shared/tabProps", () => ({
    keepWithTab: () => undefined,
    dropFromTab: (names: string[]) => {
        if (names.length === 0) return;

        dropped.push(names);
        const kept = { ...page.props.artifactPreviews };
        names.forEach((name) => delete kept[name.split(".")[1]!]);
        page.props.artifactPreviews = kept;
    },
}));

const { default: ArtifactCardBody } = await import("./ArtifactCardBody.vue");

let total = 0;

function pageFrom(key: string): ArtifactPreviewPageData {
    const first = Number(key.split("_")[1]);
    const count = Math.max(0, total - first + 1);

    return {
        total,
        screens: Array.from({ length: count }, (_, at) => ({
            title: `S${first + at}`,
            frame: { address: `/artifact-screens/${first + at}`, title: `S${first + at}`, width: 1280, height: 800 },
            line: null,
            inProgress: null,
            href: `/artifacts/1/version/1?screen=${first + at}`,
        })),
    };
}

async function shownCard(screens: number, open: Ref<boolean> = ref(true)) {
    total = screens;
    const card = { artifactId: "01art" } as ArtifactCardData;
    const shown = mount(ArtifactCardBody, {
        props: { card },
        global: { provide: { [recordCardOpenKey as symbol]: open } },
    });
    await flushPromises();

    return shown;
}

function titles(shown: Awaited<ReturnType<typeof shownCard>>): string[] {
    return shown.findAll("[data-screen-preview]").map((preview) => preview.text());
}

describe("ArtifactCardBody", () => {
    beforeEach(() => {
        page.props.artifactPreviews = {};
        asked.length = 0;
        dropped.length = 0;
    });

    it("asks and draws nothing while the card is closed", async () => {
        const shown = await shownCard(12, ref(false));

        expect(asked).toEqual([]);
        expect(shown.findAll("iframe")).toHaveLength(0);
        shown.unmount();
    });

    it("reads all screens at once and draws them in one strip", async () => {
        const shown = await shownCard(12);

        expect(titles(shown)).toEqual(Array.from({ length: 12 }, (_, at) => `S${at + 1}`));
        expect(shown.get("[data-screen-preview]").attributes("href")).toBe("/artifacts/1/version/1?screen=1");
        expect(asked).toEqual([["artifactPreviews.01art_1"]]);
        shown.unmount();
    });

    it("forgets what it read once the card closes or goes", async () => {
        const open = ref(true);
        const shown = await shownCard(3, open);

        open.value = false;
        await nextTick();

        expect(page.props.artifactPreviews).toEqual({});
        expect(shown.findAll("iframe")).toHaveLength(0);

        open.value = true;
        await flushPromises();
        shown.unmount();
        await nextTick();

        expect(page.props.artifactPreviews).toEqual({});
    });
});
