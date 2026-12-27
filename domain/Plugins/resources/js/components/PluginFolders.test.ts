// @vitest-environment happy-dom
import { enableAutoUnmount, mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, reactive } from "vue";
import type { PageActionData } from "@generated/types/core";
import type { PluginFolderData, PluginFolderOfferData, PluginFoldersData } from "@generated/types/plugins";
import { hosted } from "@shared/testing/pageActionHost";
import { translate } from "@shared/translate";

type Save = {
    data: { checked?: string[]; leftOut?: string[] };
    options: {
        onSuccess: (page: { flash: unknown }) => void;
        onError: (errors: Record<string, string>) => void;
        onFinish: () => void;
    };
};

type Read = {
    only: string[];
    data: { offers: string; words: string };
    onSuccess: () => void;
    onFinish: () => void;
};

const saves: Save[] = [];
const reads: Read[] = [];
const page = reactive<{ props: { folderOffers?: PluginFolderOfferData[] }; flash: unknown }>({ props: {}, flash: {} });

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => page,
    router: {
        on: () => () => undefined,
        post: (_href: string, data: Save["data"], options: Save["options"]) => saves.push({ data, options }),
        reload: (options: Read) => reads.push(options),
    },
}));

const { default: PluginFolders } = await import("./PluginFolders.vue");
const { OFFERS_PAUSE } = await import("../composables/folderOffers");
const { provideProjectSaves } = await import("../composables/projectSaves");

enableAutoUnmount(afterEach);

function folder(pattern: string, count: number | null = 10, isGone = false): PluginFolderData {
    return { pattern, count, isGone };
}

const LISTS: PluginFoldersData = {
    filesCount: 10368,
    isLooking: false,
    search: null,
    failure: null,
    checked: [folder("app", 2465), folder("domain", 6976)],
    leftOut: [folder("**/tests", 1666), folder("**/migrations", 479), folder("**/vendor", null)],
};

/** The button that looks for the folders again, with the words of the plugin. */
const SEARCH: PageActionData = {
    key: "search",
    label: "Auto detect",
    icon: null,
    href: "/actions/search",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    confirm: "Replace the folders?",
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    method: "post",
    adds: null,
};

const shown = reactive({ folders: LISTS, disabled: false });

function showFolders(folders: Partial<PluginFoldersData> = {}, disabled = false): VueWrapper {
    shown.folders = { ...LISTS, ...folders };
    shown.disabled = disabled;

    const page = defineComponent({
        setup() {
            provideProjectSaves(() => ({ href: "/settings", seenRevision: 1 }));

            return () => h(PluginFolders, { folders: shown.folders, disabled: shown.disabled });
        },
    });

    return mount(hosted(page), { attachTo: document.body });
}

function groupOf(view: VueWrapper, position: 0 | 1) {
    return view.findAll("[data-plugin-folder-group]")[position]!;
}

function namesIn(view: VueWrapper, position: 0 | 1): string[] {
    return groupOf(view, position)
        .findAll("[data-plugin-folder]")
        .map((line) => line.attributes("data-plugin-folder")!);
}

function lineOf(view: VueWrapper, pattern: string) {
    return view.get(`[data-plugin-folder="${pattern}"]`);
}

async function openField(view: VueWrapper, position: 0 | 1) {
    await groupOf(view, position).get("[data-plugin-folder-add]").trigger("click");

    return view.get("input");
}

async function answerOffers(offers: PluginFolderOfferData[]): Promise<void> {
    page.props.folderOffers = offers;
    reads.at(-1)!.onSuccess();
    reads.at(-1)!.onFinish();
    await nextTick();
    await nextTick();
}

async function type(view: VueWrapper, words: string, offers: PluginFolderOfferData[]): Promise<void> {
    await view.get("input").setValue(words);
    vi.advanceTimersByTime(OFFERS_PAUSE);
    await answerOffers(offers);
}

async function acceptSave(folders: Partial<PluginFoldersData>): Promise<void> {
    shown.folders = { ...shown.folders, ...folders };
    await nextTick();

    const { options } = saves.at(-1)!;

    options.onSuccess({ flash: {} });
    options.onFinish();
    await nextTick();
}

async function refuseSave(reason: string): Promise<void> {
    const { options } = saves.at(-1)!;

    options.onError({ folder: reason });
    options.onFinish();
    await nextTick();
}

const lang = { pattern: "**/lang", count: 49, isListed: false };
const chatLang = { pattern: "domain/Chat/lang", count: 2, isListed: false };

describe("the folders of a plugin", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        saves.length = 0;
        reads.length = 0;
        page.props = {};
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it("has the button of the plugin, and none for a plugin that cannot look for folders", async () => {
        const view = showFolders({ search: SEARCH });

        expect(view.findAll("button").filter((button) => button.text() === "Auto detect")).toHaveLength(1);

        shown.folders = LISTS;
        await nextTick();

        expect(view.text()).not.toContain("Auto detect");
    });

    it("hides the button while the plugin looks", () => {
        const view = showFolders({ search: SEARCH, isLooking: true });

        expect(view.text()).not.toContain("Auto detect");
    });

    it("says that a search failed in place of the number of files", () => {
        const view = showFolders({ search: SEARCH, failure: "Search failed" });

        expect(view.get("[data-plugin-folder-failure]").text()).toBe("Search failed");
        expect(view.find("[data-plugin-folder-files]").exists()).toBe(false);
    });

    it("shows both lists with their counts, and none for a folder without one", () => {
        const view = showFolders();

        expect(view.get("[data-plugin-folder-files]").text()).toContain("10,368");
        expect(namesIn(view, 0)).toEqual(["app", "domain"]);
        expect(namesIn(view, 1)).toEqual(["**/tests", "**/migrations", "**/vendor"]);
        expect(lineOf(view, "**/tests").get("[data-plugin-folder-count]").text()).toBe("1,666");
        expect(lineOf(view, "**/vendor").find("[data-plugin-folder-count]").exists()).toBe(false);
    });

    it("shows a folder that is gone without a count", () => {
        const view = showFolders({ checked: [folder("packages/ui", null, true)] });

        expect(lineOf(view, "packages/ui").find("[data-plugin-folder-gone]").exists()).toBe(true);
        expect(lineOf(view, "packages/ui").find("[data-plugin-folder-count]").exists()).toBe(false);
    });

    it("names the whole project in words, with its count and its remove", async () => {
        const view = showFolders({ checked: [folder(".", 18215)] });
        const words = translate("plugins.frontend.plugin_folder_name.whole_project");
        const line = lineOf(view, ".");

        expect(line.text()).toContain(words);
        expect(line.get("[data-plugin-folder-count]").text()).toBe("18,215");

        const remove = line.get("[data-plugin-folder-remove]");

        expect(remove.attributes("aria-label")).toContain(words);

        await remove.trigger("click");
        expect(saves[0]!.data.checked).toEqual([]);
    });

    it("adds the whole project for a dot", async () => {
        const view = showFolders();
        const input = await openField(view, 0);

        await type(view, ".", [
            { pattern: ".", count: 18215, isListed: false },
            { pattern: ".github", count: 12, isListed: false },
        ]);
        await input.trigger("keydown", { key: "Enter" });

        expect(saves[0]!.data.checked).toEqual(["app", "domain", "."]);
    });

    it("shows a single file as it is written", () => {
        const view = showFolders({ checked: [folder("manage.py", 1), folder("tools/run.py", 1)] });

        expect(lineOf(view, "manage.py").text()).toMatch(/^manage\.py\s*1$/);
        expect(lineOf(view, "tools/run.py").text()).toMatch(/^tools\/run\.py\s*1$/);
    });

    it("says what holds where a list is empty, and can still be added to", () => {
        const view = showFolders({ filesCount: null, checked: [], leftOut: [] });

        expect(view.findAll("[data-plugin-folder-blank]")).toHaveLength(2);
        expect(view.findAll("[data-plugin-folder-add]")).toHaveLength(2);
        expect(view.find("[data-plugin-folder-files]").exists()).toBe(false);
    });

    it("keeps the place of the lists while the plugin looks for them", () => {
        const view = showFolders({ filesCount: null, isLooking: true, checked: [], leftOut: [] });

        expect(view.findAll("[data-plugin-folders-looking]")).toHaveLength(2);
        expect(view.find("[data-plugin-folder-blank]").exists()).toBe(false);
        expect(view.find("[data-plugin-folder-add]").exists()).toBe(false);
    });

    it("gives nothing to change to who may only look", () => {
        const view = showFolders({}, true);

        expect(namesIn(view, 0)).toEqual(["app", "domain"]);
        expect(view.findAll("button")).toHaveLength(0);
    });

    it("shows the first twelve of a long list and the rest after a press", async () => {
        const many = Array.from({ length: 15 }, (_, place) => folder(`folder-${place}`));
        const view = showFolders({ leftOut: many });

        expect(namesIn(view, 1)).toHaveLength(12);

        await view.get("[data-plugin-folder-more]").trigger("click");

        expect(namesIn(view, 1)).toHaveLength(15);
        expect(view.find("[data-plugin-folder-more]").exists()).toBe(false);
    });

    it("shows six folders and five suggestions on a phone", async () => {
        const phone = { matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() };
        const many = Array.from({ length: 8 }, (_, place) => folder(`folder-${place}`));

        vi.stubGlobal("matchMedia", () => phone);

        const view = showFolders({ leftOut: many });

        await nextTick();
        expect(namesIn(view, 1)).toHaveLength(6);

        await openField(view, 1);
        await answerOffers(many.map(({ pattern }) => ({ pattern: `other/${pattern}`, count: 1, isListed: false })));

        expect(view.findAll('[role="option"]')).toHaveLength(5);
    });

    it("offers folders for the list at once and again for the words typed", async () => {
        const view = showFolders();

        await openField(view, 0);
        expect(reads[0]).toMatchObject({ only: ["folderOffers"], data: { offers: "checked", words: "" } });

        await type(view, "lan", [lang, chatLang]);
        expect(reads[1]).toMatchObject({ data: { offers: "checked", words: "lan" } });
        expect(view.findAll('[role="option"]')).toHaveLength(2);
    });

    it("adds the chosen folder with Enter, puts it last and keeps the field open for the next", async () => {
        const view = showFolders();
        const input = await openField(view, 1);

        await type(view, "lan", [lang, chatLang]);
        await input.trigger("keydown", { key: "ArrowDown" });
        await input.trigger("keydown", { key: "Enter" });

        expect(saves[0]!.data.leftOut).toEqual(["**/tests", "**/migrations", "**/vendor", "domain/Chat/lang"]);

        await acceptSave({ leftOut: [folder("domain/Chat/lang", 2000), ...LISTS.leftOut] });

        expect(namesIn(view, 1).at(-1)).toBe("domain/Chat/lang");
        expect(lineOf(view, "domain/Chat/lang").find("[data-plugin-folder-fresh]").exists()).toBe(true);
        expect(view.get("input").element.value).toBe("");
        expect(view.find('[role="option"]').exists()).toBe(false);
    });

    it("chooses for the words typed when Enter comes before their offers", async () => {
        const view = showFolders();
        const input = await openField(view, 1);

        await answerOffers([chatLang]);
        await input.setValue("lan");
        await input.trigger("keydown", { key: "Enter" });

        expect(saves).toHaveLength(0);

        vi.advanceTimersByTime(OFFERS_PAUSE);
        await answerOffers([lang, chatLang]);

        expect(saves[0]!.data.leftOut?.at(-1)).toBe("**/lang");
    });

    it("says so when nothing matches, and why the server refused it once entered", async () => {
        const view = showFolders();
        const input = await openField(view, 1);

        await type(view, "**/spec", []);

        expect(view.find("[data-plugin-folder-note]").exists()).toBe(true);
        expect(input.attributes("aria-invalid")).toBeUndefined();

        await input.trigger("keydown", { key: "Enter" });
        await refuseSave("Refused here");

        expect(view.get("[data-plugin-folder-note]").text()).toBe("Refused here");
        expect(input.attributes("aria-invalid")).toBe("true");
        expect(input.element.value).toBe("**/spec");

        await input.setValue("**/spe");
        expect(input.attributes("aria-invalid")).toBeUndefined();
    });

    it("can be entered again when the save got lost without an answer", async () => {
        const view = showFolders();
        const input = await openField(view, 1);

        await type(view, "lan", [lang]);
        await input.trigger("keydown", { key: "Enter" });
        saves[0]!.options.onFinish();
        await input.trigger("keydown", { key: "Enter" });

        expect(saves).toHaveLength(2);
        expect(input.element.value).toBe("lan");
    });

    it.each(["../shared", "/etc", "~/notes", "C:\\work", "app/../.."])(
        "refuses %s at once, as it lies outside the project",
        async (words) => {
            const view = showFolders();
            const input = await openField(view, 1);

            await type(view, words, []);
            await input.trigger("keydown", { key: "Enter" });

            expect(input.attributes("aria-invalid")).toBe("true");
            expect(saves).toHaveLength(0);
        },
    );

    it("cannot choose a folder that is in the list already", async () => {
        const view = showFolders();
        const input = await openField(view, 1);

        await type(view, "tests", [{ pattern: "**/tests", count: 1666, isListed: true }]);

        expect(view.get('[data-plugin-folder-offer="**/tests"]').attributes("disabled")).toBeDefined();

        await input.trigger("keydown", { key: "Enter" });
        expect(saves).toHaveLength(0);
    });

    it("strikes out a removed folder in its place and puts it back", async () => {
        const view = showFolders();

        await lineOf(view, "**/migrations").get("[data-plugin-folder-remove]").trigger("click");

        expect(saves[0]!.data.leftOut).toEqual(["**/tests", "**/vendor"]);

        await acceptSave({ leftOut: [LISTS.leftOut[0]!, LISTS.leftOut[2]!] });

        expect(namesIn(view, 1)).toEqual(["**/tests", "**/migrations", "**/vendor"]);
        expect(lineOf(view, "**/migrations").find("[data-plugin-folder-count]").exists()).toBe(false);

        await lineOf(view, "**/migrations").get("[data-plugin-folder-undo]").trigger("click");

        expect(saves[1]!.data.leftOut).toEqual(["**/tests", "**/vendor", "**/migrations"]);

        await acceptSave({ leftOut: LISTS.leftOut });

        expect(lineOf(view, "**/migrations").find("[data-plugin-folder-undo]").exists()).toBe(false);
        expect(namesIn(view, 1)).toEqual(["**/tests", "**/migrations", "**/vendor"]);
    });

    it("says what holds once the last checked folder is removed", async () => {
        const view = showFolders({ checked: [folder("app")] });

        await lineOf(view, "app").get("[data-plugin-folder-remove]").trigger("click");

        expect(groupOf(view, 0).find("[data-plugin-folder-blank]").exists()).toBe(true);
        expect(groupOf(view, 0).find("[data-plugin-folder-undo]").exists()).toBe(true);
    });

    it("has one field open at a time, which Escape closes", async () => {
        const view = showFolders();

        await openField(view, 0);
        await openField(view, 1);

        expect(view.findAll("input")).toHaveLength(1);
        expect(groupOf(view, 0).find("input").exists()).toBe(false);

        await view.get("input").trigger("keydown", { key: "Escape" });

        expect(view.find("input").exists()).toBe(false);
    });
});
