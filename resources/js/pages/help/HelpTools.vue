<script setup lang="ts">
import { computed, onUnmounted, ref, useTemplateRef, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ToolLine from "@components/help/ToolLine.vue";
import ReadingSearch from "@components/reading/ReadingSearch.vue";
import ReadingState from "@components/reading/ReadingState.vue";
import { useReadingPage } from "@/composables/readingPage";
import { translate } from "@shared/translate";
import { holdsWordStarts } from "@shared/wordStart";
import type { HelpToolsPage } from "@/generated/types/core";

/**
 * Every tool of the agents in the groups they belong to, with a field that keeps those that hold what is typed. The
 * contents beside it then count what is left.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<HelpToolsPage, "toolGroups">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const words = ref("");
const search = useTemplateRef<InstanceType<typeof ReadingSearch>>("search");

// ----------[ Composables ]----------

const page = useReadingPage();

// ----------[ Computed ]----------

const shownGroups = computed(() =>
    props.toolGroups
        .map((group) => ({
            ...group,
            tools: group.tools.filter((tool) => holdsWordStarts(`${tool.name} ${tool.description}`, words.value)),
        }))
        .filter(({ tools }) => tools.length > 0),
);

const counts = computed(() => {
    if (words.value.trim() === "") return null;

    return Object.fromEntries(shownGroups.value.map(({ href, tools }) => [href, tools.length]));
});

// ----------[ Watchers ]----------

watch(counts, countInContents);

// ----------[ Lifecycle ]----------

onUnmounted(() => countInContents(null));

// ----------[ Methods ]----------

function countInContents(found: Record<string, number> | null): void {
    if (page !== undefined) page.counts.value = found;
}

function clear(): void {
    words.value = "";
    search.value?.focus();
}
</script>

<template>
    <div class="-mt-2 flex flex-col max-[760px]:mt-0" data-help-tools>
        <ReadingSearch ref="search" v-model="words" size="medium" :label="translate('core.frontend.help.find_a_tool')" />
        <template v-for="group in shownGroups" :key="group.key">
            <section :id="group.key" class="scroll-mt-6 pt-7.25">
                <h2 class="m-0 mb-1.25 flex h-5 items-center gap-1.5 text-body font-medium text-text">
                    {{ group.title }}
                    <span class="font-normal text-text-3 tabular-nums">{{ group.tools.length }}</span>
                </h2>
                <template v-for="tool in group.tools" :key="tool.name">
                    <ToolLine :tool="tool" :words="words" />
                </template>
            </section>
        </template>
        <template v-if="shownGroups.length === 0">
            <ReadingState
                icon="search"
                :title="translate('core.frontend.help.no_tools')"
                :detail="`“${words.trim()}”`"
                class="mt-18"
            >
                <SecondaryButton @click="clear">{{ translate("core.frontend.reading.clear") }}</SecondaryButton>
                <SecondaryButton @click="page?.searchAll(words)">
                    {{ translate("core.frontend.help.search_all") }}
                </SecondaryButton>
            </ReadingState>
        </template>
    </div>
</template>
