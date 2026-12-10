import { describe, expect, it } from "vitest";
import { selectionsOf, type Alias } from "./pageSelections";

const ALIASES: Alias[] = [
    ["@components", "resources/js/components"],
    ["@", "resources/js"],
];

function page(script: string, template = ""): string {
    return `<script setup lang="ts">\n${script}\n</script>\n\n<template>\n${template}\n</template>\n`;
}

describe("selectionsOf", () => {
    it("finds a reload through an aliased router import on its line", () => {
        const sources = {
            "resources/js/pages/tasks/Index.vue": page(
                ['import { router as inertia } from "@inertiajs/vue3";', 'inertia.reload({ only: ["tasks"] });'].join("\n"),
            ),
        };

        const [selection] = selectionsOf(sources, ALIASES)["resources/js/pages/tasks/Index.vue"].selections;

        expect(selection).toMatchObject({ line: 3, trigger: "router.reload", keys: ["tasks"], pages: ["tasks/Index"] });
    });

    it("follows a destructured router method and a constant list", () => {
        const script = [
            'import { router } from "@inertiajs/vue3";',
            "const { reload } = router;",
            'const COUNTS = ["openCount", "doneCount"] as const;',
            "function refresh() {",
            "    reload({ except: COUNTS });",
            "}",
        ].join("\n");

        const report = selectionsOf({ "resources/js/pages/Counts.vue": page(script) }, ALIASES)["resources/js/pages/Counts.vue"];

        expect(report.selections).toEqual([
            {
                line: 6,
                trigger: "router.reload",
                keys: ["doneCount", "openCount"],
                keyFamilies: [],
                dataFields: [],
                injected: [],
                isExcept: true,
                destination: null,
                pages: ["Counts"],
            },
        ]);
        expect(report.unresolved).toEqual([]);
    });

    it("expands a template binding to the alternatives of its computed value", () => {
        const script = [
            'import { Link } from "@inertiajs/vue3";',
            'import { computed, ref } from "vue";',
            "const isOpen = ref(false);",
            'const selected = computed(() => (isOpen.value ? ["brief"] : ["brief", "dependencies"]));',
        ].join("\n");
        const template = '<Link href="/tasks/1" :only="selected">Open</Link>';

        const report = selectionsOf({ "resources/js/pages/tasks/Show.vue": page(script, template) }, ALIASES);

        expect(report["resources/js/pages/tasks/Show.vue"].selections).toMatchObject([
            { line: 9, trigger: "Link", keys: ["brief", "dependencies"] },
        ]);
    });

    it("reports a wrapper's forwarded only at the call site, not inside the wrapper", () => {
        const pager = [
            "<script setup lang=\"ts\">",
            'import { Link } from "@inertiajs/vue3";',
            "defineProps<{ href: string; only?: string[] }>();",
            "</script>",
            "<template>",
            '    <Link :href="href" :only="only"><slot /></Link>',
            "</template>",
        ].join("\n");
        const host = page(
            'import PagerStep from "@components/list/PagerStep.vue";',
            "<PagerStep href=\"/templates?page=2\" :only=\"['savedTemplates']\">Next</PagerStep>",
        );
        const sources = { "resources/js/components/list/PagerStep.vue": pager, "resources/js/pages/Templates.vue": host };

        const report = selectionsOf(sources, ALIASES);

        expect(report["resources/js/components/list/PagerStep.vue"].selections).toEqual([]);
        expect(report["resources/js/pages/Templates.vue"].selections).toMatchObject([
            { line: 6, trigger: "PagerStep", keys: ["savedTemplates"], pages: ["Templates"] },
        ]);
    });

    it("resolves a script wrapper that forwards its parameter into only", () => {
        const helper = [
            'import { router } from "@inertiajs/vue3";',
            "export function reloadAlone(keys: string[]) {",
            "    return () => router.reload({ only: keys });",
            "}",
        ].join("\n");
        const host = page('import { reloadAlone } from "@/composables/reloadAlone";\nconst refresh = reloadAlone(["proofs"]);');
        const sources = { "resources/js/composables/reloadAlone.ts": helper, "resources/js/pages/Proofs.vue": host };

        const report = selectionsOf(sources, ALIASES)["resources/js/pages/Proofs.vue"];

        expect(report.selections).toMatchObject([{ line: 3, trigger: "reloadAlone()", keys: ["proofs"] }]);
    });

    it("names every page that mounts a shared component, through its importers", () => {
        const shared = page('import { router } from "@inertiajs/vue3";\nrouter.reload({ only: ["assignedAgents"] });');
        const importer = page('import AgentList from "@components/AgentList.vue";', "<AgentList />");
        const sources = {
            "resources/js/components/AgentList.vue": shared,
            "resources/js/pages/projects/Show.vue": importer,
            "resources/js/pages/accounts/Show.vue": importer,
        };

        const [selection] = selectionsOf(sources, ALIASES)["resources/js/components/AgentList.vue"].selections;

        expect(selection.pages).toEqual(["accounts/Show", "projects/Show"]);
    });

    it("reports occurrence keys built from a prefix as their key family", () => {
        const script = [
            'import { useOccurrence } from "@/framework/useOccurrence";',
            'import { router } from "@inertiajs/vue3";',
            'const branch = useOccurrence("agentBranch", "branch", () => "7");',
            "const reloadPhase = (id: string) => router.reload({ only: [`phaseTasks_${id}`] });",
        ].join("\n");

        const report = selectionsOf({ "resources/js/pages/Agents.vue": page(script) }, ALIASES)["resources/js/pages/Agents.vue"];

        expect(report.selections.map((selection) => selection.keyFamilies)).toEqual([["agentBranch_"], ["phaseTasks_"]]);
    });

    it("lists a dynamic name and an unmounted file as unresolved instead of dropping them", () => {
        const script = ['import { router } from "@inertiajs/vue3";', "router.reload({ only: namesFromServer() });"].join("\n");

        const report = selectionsOf({ "resources/js/components/Loose.vue": page(script) }, ALIASES)[
            "resources/js/components/Loose.vue"
        ];

        expect(report.unresolved).toEqual([
            { line: 3, trigger: "router.reload", reason: "dynamic name namesFromServer()" },
            { line: 3, trigger: "router.reload", reason: "no page mounts this file" },
        ]);
    });
    it("follows a field of a parameter to the caller's names, and to the parameter's default when left out", () => {
        const window = [
            'import { router, useProp } from "@inertiajs/vue3";',
            "type Names = { members: string; debugLines: string };",
            'export const pageNames: Names = { members: "members", debugLines: "debugLines" };',
            "export function useWindow(names: Names = pageNames) {",
            "    const { value: members } = useProp(names.members);",
            "    function more(): void {",
            "        router.reload({ only: [names.debugLines] });",
            "    }",
            "    return { members, more };",
            "}",
        ].join("\n");
        const editor = page(
            [
                'import { useWindow } from "@/composables/useWindow";',
                'const editorNames = { members: "editorMembers", debugLines: "editorDebugLines" };',
                "useWindow(editorNames);",
            ].join("\n"),
        );
        const chat = page('import { useWindow } from "@/composables/useWindow";\nuseWindow();');
        const sources = {
            "resources/js/composables/useWindow.ts": window,
            "resources/js/pages/Editor.vue": editor,
            "resources/js/pages/Chat.vue": chat,
        };

        const report = selectionsOf(sources, ALIASES);

        expect(report["resources/js/composables/useWindow.ts"].unresolved).toEqual([]);
        expect(report["resources/js/pages/Editor.vue"].selections).toMatchObject([
            { line: 4, trigger: "useProp", keys: ["editorMembers"] },
            { line: 4, trigger: "useWindow()", keys: ["editorDebugLines"] },
        ]);
        expect(report["resources/js/pages/Editor.vue"].reads).toEqual({ editorMembers: ["*"] });
        expect(report["resources/js/pages/Chat.vue"].selections).toMatchObject([
            { trigger: "useProp", keys: ["members"] },
            { trigger: "useWindow()", keys: ["debugLines"] },
        ]);
    });

    it("names a field of a generated server type, and a field of a value the server sent, as data fields", () => {
        const script = [
            'import { router, useProp } from "@inertiajs/vue3";',
            'import type { ScrollScopeData, ActionData } from "@generated/types/chat";',
            "const props = defineProps<{ scope: ScrollScopeData; agent: { tabs: { href: string; only: string[] }[] } }>();",
            "const { value: dock } = useProp(props.scope.dock);",
            'const tab = props.agent.tabs.find((candidate) => candidate.href === "/");',
            "function selectionOf(action: ActionData): string[] | undefined {",
            "    return action.only.length > 0 ? action.only : undefined;",
            "}",
            "router.visit(\"/\", { only: tab === undefined ? undefined : [...tab.only, \"sheet\"] });",
        ].join("\n");
        const template = '<Link href="/" :only="selectionOf(action)">Go</Link><InfiniteScroll :data="scope.dock" />';

        const report = selectionsOf({ "resources/js/pages/Agent.vue": page(script, template) }, ALIASES)[
            "resources/js/pages/Agent.vue"
        ];

        expect(report.unresolved).toEqual([]);
        expect(report.selections.map((selection) => [selection.keys, selection.dataFields])).toEqual([
            [[], ["ScrollScopeData.dock"]],
            [["sheet"], ["*.only"]],
            [[], ["ActionData.only"]],
            [[], ["ScrollScopeData.dock"]],
        ]);
    });

    it("reads the names injected under a key from the provide calls that name them, through their wrappers", () => {
        const hostKey = [
            'import { inject, provide } from "vue";',
            'const HOST_KEY = Symbol("host");',
            "export function provideHostKey(keyName: string): void {",
            "    provide(HOST_KEY, keyName);",
            "}",
            "export function useHostKey(): string {",
            '    return inject<string>(HOST_KEY, "page");',
            "}",
        ].join("\n");
        const host = page('import { provideHostKey } from "@/framework/hostKey";\nprovideHostKey("task");');
        const form = page(
            [
                'import { router } from "@inertiajs/vue3";',
                'import { useHostKey } from "@/framework/hostKey";',
                "router.reload({ only: [useHostKey()] });",
            ].join("\n"),
        );
        const sources = {
            "resources/js/framework/hostKey.ts": hostKey,
            "resources/js/pages/tasks/Show.vue": host,
            "resources/js/pages/tasks/Form.vue": form,
        };

        const report = selectionsOf(sources, ALIASES);

        expect(report["resources/js/pages/tasks/Show.vue"].provided).toEqual([
            { key: "resources/js/framework/hostKey.ts#HOST_KEY", keys: ["task"], keyFamilies: [], pages: ["tasks/Show"] },
        ]);
        expect(report["resources/js/pages/tasks/Form.vue"].selections).toMatchObject([
            { line: 4, keys: [], injected: ["resources/js/framework/hostKey.ts#HOST_KEY"] },
        ]);
    });

    it("takes a reload function's options as a selection and leaves the batch that merges them to its callers", () => {
        const batch = [
            'import type { ReloadOptions } from "@inertiajs/core";',
            'import { router } from "@inertiajs/vue3";',
            'type Read = Pick<ReloadOptions, "only" | "reset">;',
            "export type Reload = (read: Read) => void;",
            "export function useReload(): Reload {",
            "    return (read) => visitTogether([read]);",
            "}",
            "function visitTogether(reads: Read[]): void {",
            "    router.reload({ only: [...new Set(reads.flatMap((read) => read.only ?? []))] });",
            "}",
        ].join("\n");
        const caller = page(
            [
                'import { useReload } from "@/composables/useReload";',
                "const reload = useReload();",
                'reload({ only: ["history"] });',
                "const folded = (ids: string[]) => ids.map((id) => `foldedChat_${id}`);",
            ].join("\n"),
        );
        const sources = { "resources/js/composables/useReload.ts": batch, "resources/js/pages/Chat.vue": caller };

        const report = selectionsOf(sources, ALIASES);

        expect(report["resources/js/composables/useReload.ts"].unresolved).toEqual([]);
        expect(report["resources/js/pages/Chat.vue"].selections).toMatchObject([
            { line: 4, trigger: "reload()", keys: ["history"] },
        ]);
    });

    it("takes the props of an intersection type as the component's own, so a forwarded one makes it a wrapper", () => {
        const pager = [
            '<script setup lang="ts">',
            'import { Link } from "@inertiajs/vue3";',
            'import type { PagerData } from "@generated/types/core";',
            "defineProps<PagerData & { only?: string[] }>();",
            "</script>",
            "<template>",
            '    <Link href="/next" :only="only">Next</Link>',
            "</template>",
        ].join("\n");
        const host = page('import ListPager from "@components/list/ListPager.vue";', "<ListPager :only=\"['results']\" />");
        const sources = { "resources/js/components/list/ListPager.vue": pager, "resources/js/pages/Tasks.vue": host };

        const report = selectionsOf(sources, ALIASES);

        expect(report["resources/js/components/list/ListPager.vue"].unresolved).toEqual([]);
        expect(report["resources/js/pages/Tasks.vue"].selections).toMatchObject([{ keys: ["results"] }]);
    });

    it("names a field of a local typed with a server type, imported through either generated alias", () => {
        const script = [
            'import { router } from "@inertiajs/vue3";',
            'import type { ScrollScopeData } from "@/generated/types/chat";',
            "const props = defineProps<{ scopes: { history: string }[] }>();",
            "function seed(): void {",
            "    const scope: ScrollScopeData | undefined = props.scopes.find(() => true);",
            "    if (scope === undefined) return;",
            "    router.reload({ only: [scope.history] });",
            "}",
        ].join("\n");

        const report = selectionsOf({ "resources/js/pages/Chat.vue": page(script) }, ALIASES)[
            "resources/js/pages/Chat.vue"
        ];

        expect(report.unresolved).toEqual([]);
        expect(report.selections.map((selection) => selection.dataFields)).toEqual([["ScrollScopeData.history"]]);
    });

    it("reads props named in a Pick, indexed by a parameter of a few names, unpacked, or taken off a visit's answer", () => {
        const tab = page(
            [
                'import type { PlanGraphPage } from "@generated/types/plans";',
                'defineProps<Pick<PlanGraphPage, "graph" | "target">>();',
            ].join("\n"),
            "<div>{{ graph }} {{ target }}</div>",
        );
        const panel = page(
            [
                'import { router, usePage } from "@inertiajs/vue3";',
                "const page = usePage();",
                "const props = defineProps<{ addMethods?: string[]; addRecords?: string[] }>();",
                'function scrolled(name: "problemConsole" | "problemHistory"): unknown {',
                "    return page.props[name];",
                "}",
                "const { addMethods, addRecords } = props;",
                "router.reload({",
                '    only: ["problemHelp"],',
                "    onSuccess: (visit) => console.log(visit.props),",
                "});",
            ].join("\n"),
        );
        const sources = { "resources/js/pages/GraphTab.vue": tab, "resources/js/pages/Panel.vue": panel };

        const report = selectionsOf(sources, ALIASES);

        expect(Object.keys(report["resources/js/pages/GraphTab.vue"].reads).sort()).toEqual(["graph", "target"]);
        expect(Object.keys(report["resources/js/pages/Panel.vue"].reads).sort()).toEqual([
            "addMethods",
            "addRecords",
            "problemConsole",
            "problemHelp",
            "problemHistory",
        ]);
    });
});
