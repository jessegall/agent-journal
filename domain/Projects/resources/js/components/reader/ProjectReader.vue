<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import WayCards from "@components/list/WayCards.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import PageTabs from "@components/tabs/PageTabs.vue";
import ProjectChoice from "../section/ProjectChoice.vue";
import ProjectFacts from "../section/ProjectFacts.vue";
import ProjectCopySettings from "../section/ProjectCopySettings.vue";
import ProjectFiles from "../section/ProjectFiles.vue";
import ProjectMoments from "../section/ProjectMoments.vue";
import ProjectNotice from "../section/ProjectNotice.vue";
import ProjectSection from "../section/ProjectSection.vue";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import type { RecordReaderData } from "@generated/types/core";
import type { ProjectShowPage } from "@generated/types/projects";
import { partsOf, type RecordParts } from "@components/reader/shownRecord";

/**
 * A project beside its list: the record reader with the state of the project under its title, then what is wrong, its
 * sections in two columns where there is room, and how to remove it at the end.
 */

// ----------[ Setup ]----------

const props = defineProps<
    RecordParts & Pick<ProjectShowPage, "reader" | "sections" | "isMachineOnline" | "copySettings">
>();

defineOptions({
    inheritAttrs: false,
});

const PRESENCE_INTERVAL = 15_000;

// ----------[ Composables ]----------

const page = usePage();
const presence = usePoll(PRESENCE_INTERVAL, { only: ["isMachineOnline"] }, { autoStart: false, background: "pause" });

// ----------[ Computed ]----------

const titled = computed<RecordReaderData>(() => ({
    ...props.reader,
    state: props.sections.state,
    facts: props.sections.facts,
}));

const mainSections = computed(() =>
    [props.sections.agents, props.sections.chats].filter((section) => section !== undefined),
);

const sideSections = computed(() =>
    [props.sections.tests, props.sections.docker, props.sections.backups].filter((section) => section !== undefined),
);

const tabs = computed(() => [
    { label: translate("projects.frontend.reader.project_tab"), href: page.url, isOpen: true },
    ...props.sections.tabs,
]);

const hasMain = computed(() => props.sections.files !== undefined || mainSections.value.length > 0);

// ----------[ Watchers ]----------

watch(() => props.sections.hasWatchedComputer, watchPresence, { immediate: true });
watch(() => props.isMachineOnline, showPresence);

// ----------[ Methods ]----------

function watchPresence(isWatched: boolean): void {
    if (isWatched) presence.start();
    else presence.stop();
}

function showPresence(): void {
    reloadProps({ only: ["sections"] });
}
</script>

<template>
    <RecordReader :reader="titled" v-bind="partsOf(props)" is-main-first>
        <template #main>
            <div class="pt-4 pb-7" data-project-sections>
                <template v-if="sections.tabs.length > 0">
                    <PageTabs class="px-6 pb-4" :tabs="tabs" :label="translate('projects.frontend.reader.pages')" />
                </template>
                <template v-if="sections.notices.length > 0">
                    <div class="flex flex-col gap-3 px-6 pb-4">
                        <template v-for="notice in sections.notices" :key="`${notice.title} ${notice.text}`">
                            <ProjectNotice :notice="notice" />
                        </template>
                    </div>
                </template>
                <template v-if="sections.ways.length > 0">
                    <div class="flex flex-col gap-3 px-6 pb-5">
                        <p class="text-body text-text" v-text="sections.waysTitle" />
                        <WayCards :ways="sections.ways" />
                    </div>
                </template>
                <div
                    class="border-t border-line"
                    :class="{
                        '@min-[700px]:grid @min-[700px]:grid-cols-[minmax(0,1fr)_300px] @min-[1100px]:grid-cols-[minmax(0,1fr)_400px]':
                            hasMain,
                    }"
                >
                    <template v-if="hasMain">
                        <div class="min-w-0 divide-y divide-line" data-project-main>
                            <template v-if="sections.files"><ProjectFiles :files="sections.files" /></template>
                            <template v-for="section in mainSections" :key="section.title">
                                <ProjectSection :section="section" />
                            </template>
                        </div>
                    </template>
                    <div
                        class="min-w-0 divide-y divide-line"
                        :class="{
                            'border-t border-line @min-[700px]:border-t-0 @min-[700px]:border-l': hasMain,
                        }"
                        data-project-side
                    >
                        <template v-for="section in sideSections" :key="section.title">
                            <ProjectSection :section="section" />
                        </template>
                        <template v-for="choice in sections.choices" :key="choice.key">
                            <ProjectChoice :choice="choice" />
                        </template>
                        <template v-if="copySettings">
                            <ProjectCopySettings
                                :key="copySettings.save.href ?? copySettings.save.label"
                                :settings="copySettings"
                            />
                        </template>
                        <ProjectMoments :title="sections.momentsTitle" :moments="sections.moments" />
                        <ProjectFacts :title="sections.factsTitle" :fields="sections.fields" />
                    </div>
                </div>
                <template v-if="sections.removal">
                    <div class="border-y border-line"><ProjectSection :section="sections.removal" is-outlined /></div>
                </template>
            </div>
        </template>
    </RecordReader>
</template>
