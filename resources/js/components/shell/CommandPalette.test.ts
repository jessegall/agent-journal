// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { mount, type VueWrapper } from "@vue/test-utils";
import { reactive } from "vue";
import { afterEach, describe, expect, it, vi } from "vitest";
import { loaderTokenOf } from "@/framework/loaderTesting";

const page = reactive({
    url: "/",
    props: {
        installation: { name: "Journal", version: "6", host: "journal.example.com", isHosted: true, isDevelopment: false },
        navigation: {
            items: [
                {
                    key: "home",
                    label: "Home",
                    url: "/",
                    children: [],
                    isAtBottom: false,
                    isCounted: false,
                    isInSidebar: true,
                },
                {
                    key: "plans",
                    label: "Plans",
                    url: "/plans",
                    children: [],
                    isAtBottom: false,
                    isCounted: false,
                    isInSidebar: true,
                },
                {
                    key: "rules",
                    label: "Rules",
                    url: "/rules",
                    children: [],
                    isAtBottom: false,
                    isCounted: false,
                    isInSidebar: false,
                },
            ],
            groups: [],
            current: [],
        },
    },
});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: { visit: vi.fn(), reload: vi.fn(), on: vi.fn(() => () => undefined), replaceProp: vi.fn() },
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const { default: CommandPalette } = await import("./CommandPalette.vue");
const { useShellOverlays } = await import("@/composables/useShellOverlays");

const views: VueWrapper[] = [];

// Unmounts every palette a test opened, also when it failed before the end, so no dialog stays for the next test.
function closeAll(): void {
    views.splice(0).forEach((view) => view.unmount());
    useShellOverlays().isPaletteOpen.value = false;
}

function open(props: { canOpenProblems?: boolean } = {}) {
    const { isPaletteOpen } = useShellOverlays();
    isPaletteOpen.value = true;

    const view = mount(CommandPalette, { attachTo: document.body, props });
    views.push(view);

    return view;
}

describe("the command palette", () => {
    afterEach(() => {
        vi.useRealTimers();
        vi.mocked(router.reload).mockReset();
        closeAll();
    });

    it("lists the records the search finds for the words under the commands and pages, each opening its page", async () => {
        vi.useFakeTimers();
        vi.mocked(router.reload).mockImplementation((options) => {
            if (options?.headers?.["X-Journal-Loader"] !== "shell.search") {
                return;
            }
            options?.onSuccess?.({
                props: {
                    load_shell_search: {
                        token: loaderTokenOf(options),
                        status: "ok",
                        value: {
                            hits: [
                                {
                                    sourceKey: "tasks",
                                    sourceLabel: "Task",
                                    title: "Persist plans and phases",
                                    snippet: "",
                                    score: 1,
                                    recordType: "task",
                                    recordId: "task-1",
                                    locationLabel: null,
                                    href: "/tasks/1",
                                },
                            ],
                            status: "complete",
                            continuation: null,
                            directOpen: null,
                        },
                    },
                },
            } as never);
        });
        const view = open();
        await view.vm.$nextTick();
        const input = document.body.querySelector("input") as HTMLInputElement;

        input.value = "plans";
        input.dispatchEvent(new Event("input"));
        await vi.advanceTimersByTimeAsync(300);
        await view.vm.$nextTick();

        const options = [...document.body.querySelectorAll('[role="option"]')].map((option) =>
            option.textContent?.trim(),
        );
        expect(options).toEqual(["Plans", "Persist plans and phases"]);
        (document.body.querySelectorAll('[role="option"]')[1] as HTMLElement).click();
        expect(router.visit).toHaveBeenCalledWith("/tasks/1");
    });

    it("lists the shell commands and the pages in groups and filters them as the user types", async () => {
        const view = open();
        await view.vm.$nextTick();
        const input = document.body.querySelector("input") as HTMLInputElement;

        expect(document.body.querySelectorAll('[role="group"]')).toHaveLength(2);
        input.value = "pla";
        input.dispatchEvent(new Event("input"));
        await view.vm.$nextTick();

        expect(
            [...document.body.querySelectorAll('[role="option"]')].map((option) => option.textContent?.trim()),
        ).toEqual(["Plans"]);
        expect(input.getAttribute("aria-activedescendant")).toBe(document.body.querySelector('[role="option"]')?.id);
    });

    it("finds a page kept off the sidebar among the commands", async () => {
        const view = open();
        await view.vm.$nextTick();
        const input = document.body.querySelector("input") as HTMLInputElement;

        input.value = "rules";
        input.dispatchEvent(new Event("input"));
        await view.vm.$nextTick();
        expect(document.body.querySelectorAll('[role="option"]')).toHaveLength(1);
        input.dispatchEvent(new KeyboardEvent("keydown", { key: "Enter", bubbles: true }));

        expect(router.visit).toHaveBeenCalledWith("/rules");
    });

    it("goes to the chosen page on Enter", async () => {
        const view = open();
        await view.vm.$nextTick();
        const input = document.body.querySelector("input") as HTMLInputElement;

        input.value = "plans";
        input.dispatchEvent(new Event("input"));
        await view.vm.$nextTick();
        input.dispatchEvent(new KeyboardEvent("keydown", { key: "Enter", bubbles: true }));

        expect(router.visit).toHaveBeenCalledWith("/plans");
    });

    it("says no command matches and leaves the arrows and Enter doing nothing", async () => {
        const view = open();
        await view.vm.$nextTick();
        const input = document.body.querySelector("input") as HTMLInputElement;

        input.value = "zzz";
        input.dispatchEvent(new Event("input"));
        await view.vm.$nextTick();
        input.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowDown", bubbles: true }));
        input.dispatchEvent(new KeyboardEvent("keydown", { key: "Enter", bubbles: true }));

        expect(document.body.querySelectorAll('[role="option"]')).toHaveLength(0);
        expect(document.body.querySelector('[role="status"]')).not.toBeNull();
    });
    it("offers Show problems to the owner only and asks the layout to open them", async () => {
        const owner = open({ canOpenProblems: true });
        await owner.vm.$nextTick();

        const entry = [...document.body.querySelectorAll('[role="option"]')].find((option) =>
            option.textContent?.includes("Show problems"),
        ) as HTMLElement | undefined;
        entry?.click();
        await owner.vm.$nextTick();

        expect(entry).toBeDefined();
        expect(owner.emitted("showProblems")).toHaveLength(1);

        closeAll();
        const other = open();
        await other.vm.$nextTick();

        expect(document.body.textContent).not.toContain("Show problems");
        other.unmount();
    });
});
