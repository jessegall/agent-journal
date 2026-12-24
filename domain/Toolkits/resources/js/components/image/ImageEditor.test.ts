// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type { ImagePageData, ImageToolkitData } from "@generated/types/toolkits";
import { menuHosted } from "@shared/testing/pageActionHost";
import { navigated } from "@shared/testing/recordNavigation";
import { shell } from "@shared/testing/shellTesting";
import ImageEditor from "./ImageEditor.vue";

const post = vi.fn<(href: string, values: Record<string, unknown>) => void>();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    usePage: () => ({ props: { shell } }),
    router: {
        post: (href: string, values: Record<string, unknown>, visit: { onFinish: () => void }) => {
            post(href, values);
            visit.onFinish();
        },
    },
}));

vi.stubGlobal(
    "ResizeObserver",
    class {
        observe() {}
        disconnect() {}
    },
);

function toolkit(key: string, name: string, isCustom = false): ImageToolkitData {
    return { key, name, commands: key, tools: [], isCustom, isAdded: true };
}

function imageWith(change: Partial<ImagePageData>): ImagePageData {
    return {
        name: "Data tools",
        state: { label: "Failed", tone: "danger" },
        facts: "Built 2 days ago",
        usedBy: ["Data analyst"],
        toolkits: [toolkit("python", "Python"), toolkit("duckdb-toolkit", "DuckDB", true)],
        changes: ["+ DuckDB"],
        builtKeys: ["python"],
        canBuild: true,
        isBuilding: false,
        catalogue: [{ label: "Languages", toolkits: [toolkit("python", "Python")] }],
        updateHref: "/update",
        buildHref: "/build",
        saveToolHref: "/save",
        testToolHref: "/test",
        contextMenu: { mark: "record:toolkit_image:1" },
        failure: null,
        retryHref: null,
        failedTool: null,
        test: null,
        ...change,
    };
}

function catalogueClasses(wrapper: VueWrapper): string[] {
    return wrapper.get("[data-image-catalogue]").classes();
}

beforeEach(() => post.mockClear());

it("has the bar of every record, whose Back leads to the images", () => {
    const images = { back: { href: "/images", label: "Images" }, close: { href: "/images" } };
    const listed = navigated(menuHosted(ImageEditor), images);
    const back = mount(listed, { props: { image: imageWith({}) } }).get("[data-record-header] [data-reader-back]");

    expect(back.html()).toContain('href="/images"');
});

it("puts the toolkits of the last Build back with Undo", async () => {
    const wrapper = mount(menuHosted(ImageEditor), { props: { image: imageWith({}) } });

    await wrapper.get("[data-image-undo]").trigger("click");

    expect(post).toHaveBeenCalledWith("/update", { toolkits: ["python"] });
});

it("opens the catalogue in place of the image with Add toolkit, and goes back", async () => {
    const wrapper = mount(menuHosted(ImageEditor), { props: { image: imageWith({}) } });

    expect(catalogueClasses(wrapper)).toContain("hidden");

    await wrapper.get("[data-image-add-toolkit]").trigger("click");

    expect(catalogueClasses(wrapper)).not.toContain("hidden");

    await wrapper.get("[data-image-back]").trigger("click");

    expect(catalogueClasses(wrapper)).toContain("hidden");
});

it("edits the custom tool of a failed build in the catalogue", async () => {
    const lines = "RUN apt-get install -y duckdb";
    const failedTool = { name: "DuckDB", lines, check: "duckdb --version", toolkit: "duckdb-toolkit" };
    const image = imageWith({ failure: "E: Unable to locate package duckdb", failedTool, changes: [] });
    const wrapper = mount(menuHosted(ImageEditor), { props: { image } });

    expect(wrapper.find("[data-custom-tool]").exists()).toBe(false);

    await wrapper.get("[data-image-edit-tool]").trigger("click");
    await wrapper.get("[data-custom-tool]").trigger("submit");

    expect(post).toHaveBeenCalledWith("/save", failedTool);
});
