<script setup lang="ts">
import { Link, setLayoutProps } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import Input from "@library/Input";
import PageHeader from "@library/PageHeader";
import StateBadge from "@library/StateBadge";
import Tab from "@library/Tab";
import Tabs from "@library/Tabs";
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

setLayoutProps({ title: "Skills" });

type StateFilter = "all" | "on" | "off";

const FILTERS: readonly { value: StateFilter; label: string }[] = [
    { value: "all", label: "All" },
    { value: "on", label: "On" },
    { value: "off", label: "Off" },
];

const filter = ref<StateFilter>("all");
const words = ref("");

const listed = computed(() => {
    const searched = words.value.trim().toLowerCase();

    return props.skills.filter(
        (row) =>
            (filter.value === "all" || (filter.value === "on") === row.isOn) &&
            (searched === "" || `${row.key} ${row.description}`.toLowerCase().includes(searched)),
    );
});

function countOf(row: SkillRow): string {
    if (row.profileCount === 0) return "No profiles";

    return row.profileCount === 1 ? "1 profile" : `${row.profileCount} profiles`;
}
</script>

<template>
    <ListReaderLayout :narrow-shows="shown ? 'reader' : 'list'" :back="{ href: skillsRoute.url(), label: 'Skills' }">
        <template #top>
            <PageHeader title="Skills" :count="skills.length">
                <template v-if="skills.length > 0" #actions>
                    <Input
                        v-model="words"
                        type="search"
                        aria-label="Search skills"
                        placeholder="Search skills"
                        autocomplete="off"
                        class="w-50"
                        data-skill-search
                    />
                </template>
            </PageHeader>
        </template>
        <template #list>
            <template v-if="skills.length > 0">
                <Tabs v-model="filter" label="Show skills" variant="filters">
                    <template #tabs>
                        <template v-for="item in FILTERS" :key="item.value">
                            <Tab :value="item.value" :label="item.label" />
                        </template>
                    </template>
                </Tabs>
            </template>
            <template v-if="skills.length === 0">
                <EmptyState
                    title="No skills yet"
                    text="A skill is a file of instructions an agent reads. The journal and its modules ship them, and you can make your own."
                    icon="skill"
                />
            </template>
            <template v-else-if="listed.length === 0 && words.trim() !== ''">
                <EmptyState :title="`No skill matches “${words.trim()}”`">
                    <Button size="small" data-clear-search @click="words = ''">Clear the search</Button>
                </EmptyState>
            </template>
            <template v-else-if="listed.length === 0">
                <EmptyState :title="`No skills are ${filter}`" />
            </template>
            <template v-else>
                <ul role="list" data-skills>
                    <template v-for="row in listed" :key="row.key">
                        <li>
                            <Link :href="skillRoute(row.key)" class="block" preserve-scroll preserve-state>
                            <ListRow
                                variant="two"
                                opens
                                :dim="!row.isOn"
                                :selected="row.key === shown?.skill.key"
                                :data-skill-row="row.key"
                            >
                                <template #title><span class="font-mono">{{ row.key }}</span></template>
                                <template #subline>{{ row.description }}</template>
                                <template #trail>
                                    <template v-if="row.isOn">
                                        <span class="text-small text-text-3">{{ countOf(row) }}</span>
                                    </template>
                                    <template v-else><StateBadge label="Off" tone="quiet" /></template>
                                </template>
                            </ListRow>
                            </Link>
                        </li>
                    </template>
                </ul>
            </template>
        </template>
        <template #reader>
            <template v-if="shown">
                <SkillReader :reader="shown" />
            </template>
            <template v-else>
                <ReaderStart
                    icon="skill"
                    title="Skills"
                    text="A skill is a file of instructions an agent reads. Choose one to read it and to choose which profiles get it."
                >
                    <template v-if="skills.some((row) => row.key === 'journal')">
                        <Button size="small" :href="skillRoute('journal')">Open journal</Button>
                    </template>
                </ReaderStart>
            </template>
        </template>
    </ListReaderLayout>
</template>
