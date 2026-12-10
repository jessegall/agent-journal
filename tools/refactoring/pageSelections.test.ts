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
});
