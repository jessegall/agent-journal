<script setup lang="ts">
import { computed, ref } from "vue";
import ListPageLayout from "@library/ListPageLayout";
import type { ListPageItem, ListPageSearch, PageFilter, PageNotice } from "@library/listPageConfig";
import { skill as skillRoute, skills as skillsRoute } from "@generated/routes/accounts";
import type { SkillRow, SkillsPage } from "@library/CoreTypes";
import SkillReader from "./partials/SkillReader.vue";

/**
 * Every skill, on or off: choose one to read it beside the list, turn it on or off, and give it to profiles as Access
 * or Mandatory (Home v6 steps 49 and 50).
 */
const props = defineProps<{
    skills: SkillsPage["skills"];
    shown?: SkillsPage["shown"];
}>();

type StateFilter = "all" | "on" | "off";

const STATES: readonly { value: StateFilter; label: string }[] = [
    { value: "all", label: "All" },
    { value: "on", label: "On" },
    { value: "off", label: "Off" },
];

const state = ref<StateFilter>("all");
const words = ref("");

const listed = computed(() => {
    const searched = words.value.trim().toLowerCase();

    return props.skills.filter(
        (row) =>
            (state.value === "all" || (state.value === "on") === row.isOn) &&
            (searched === "" || `${row.key} ${row.description}`.toLowerCase().includes(searched)),
    );
});

const search = computed<ListPageSearch | null>(() =>
    props.skills.length === 0 ? null : { label: "Search skills", words: words.value, run: (next) => (words.value = next ?? "") },
);

const filters = computed<PageFilter[]>(() =>
    props.skills.length === 0
        ? []
        : STATES.map((item) => ({ label: item.label, isCurrent: item.value === state.value, run: () => (state.value = item.value) })),
);

const empty = computed<PageNotice>(() =>
    props.skills.length === 0
        ? {
            icon: "skill",
            title: "No skills yet",
            text: "A skill is a file of instructions an agent reads. The journal and its modules ship them, and you can make your own.",
        }
        : { icon: "skill", title: `No skills are ${state.value}`, text: "Choose another filter to see them." },
);

function countOf(row: SkillRow): string {
    if (row.profileCount === 0) return "No profiles";

    return row.profileCount === 1 ? "1 profile" : `${row.profileCount} profiles`;
}

function rowOf(row: SkillRow): ListPageItem {
    const state = row.isOn ? countOf(row) : "Off";

    return { key: row.key, label: row.key, subline: `${state} · ${row.description}`, href: skillRoute.url(row.key) };
}
</script>

<template>
    <ListPageLayout
        title="Skills"
        :items="listed"
        :row-of="rowOf"
        :selected-key="shown?.skill.key"
        :list-href="skillsRoute.url()"
        :is-reader-shown="Boolean(shown)"
        :search="search"
        :filters="filters"
        :actions="skills.some((row) => row.key === 'journal') ? { primary: { label: 'Open journal', href: skillRoute.url('journal') } } : {}"
        :empty="empty"
        :start="{
            icon: 'skill',
            title: 'Skills',
            text: 'A skill is a file of instructions an agent reads. Choose one to read it and to choose which profiles get it.',
        }"
        data-skills
    >
        <template v-if="shown" #reader><SkillReader :reader="shown" /></template>
    </ListPageLayout>
</template>
