<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, shallowRef, useTemplateRef, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import IconButton from "@components/button/IconButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import { useReadingKeys } from "@/composables/useReadingKeys";
import { translate } from "@shared/translate";
import type { ReaderTitleExtensionData } from "@generated/types/core";
import type {
    ArtifactHeadData,
    ArtifactLineData,
    ArtifactSheetData,
    PlayData,
    SystemHeadData,
    SystemOverviewData,
} from "@generated/types/artifacts";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";
import PlayButton from "../../components/PlayButton.vue";
import ScreenPager from "../../components/ScreenPager.vue";
import ScreenRows from "../../components/ScreenRows.vue";
import StagedScreen from "../../components/StagedScreen.vue";
import SystemOverview from "../../components/system/SystemOverview.vue";
import SystemShell from "../../components/system/SystemShell.vue";

/**
 * A version of an artifact: one screen in a frame, or every screen in its rows. A newer version that comes while the
 * page is open only says that it is there, and what is shown stays. A screen that can be played is a picture with Play
 * in the middle of what is in view of it; one with nothing to play can fill the window.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    titleExtensions: ReaderTitleExtensionData[];
    sheet: ArtifactSheetData;
    systemHead: SystemHeadData | null;
    system: SystemOverviewData | null;
    play: PlayData | null;
    playBlocked: string | null;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const shown = shallowRef({
    line: props.line,
    sheet: props.sheet,
    play: props.play,
    playBlocked: props.playBlocked,
});

const stage = useTemplateRef<InstanceType<typeof StagedScreen>>("stage");
const player = useTemplateRef<InstanceType<typeof PlayButton>>("player");

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const shownSheet = computed(() => shown.value.sheet);
const isOverview = computed(() => shownSheet.value.rows.length > 0);

// ----------[ Watchers ]----------

watch(
    () => [page.url, props.line, props.sheet, props.play, props.playBlocked] as const,
    ([url, line, sheet, play, playBlocked], [oldUrl]) => {
        if (url === oldUrl && line.version !== shown.value.line.version) return;

        shown.value = { line, sheet, play, playBlocked };
    },
);

// ----------[ Lifecycle ]----------

useReadingKeys(
    {
        previous: previousScreen,
        next: nextScreen,
        get back() {
            return isOverview.value ? leaveOverview : undefined;
        },
    },
    () => null,
);

// ----------[ Methods ]----------

function previousScreen(): void {
    if (isOverview.value) focusScreen(-1);
    else visitScreen(shown.value.sheet.previousHref);
}

function nextScreen(): void {
    if (isOverview.value) focusScreen(1);
    else visitScreen(shown.value.sheet.nextHref);
}

function focusScreen(step: -1 | 1): void {
    const pictures = [...document.querySelectorAll<HTMLElement>("[data-screen-rows] [data-screen-preview]")];
    const at = pictures.indexOf(document.activeElement as HTMLElement);

    pictures[at === -1 ? shown.value.sheet.position - 1 : at + step]?.focus();
}

function leaveOverview(): void {
    const href = shown.value.sheet.allScreensHref;

    if (href !== null) router.visit(href, { preserveState: true });
}

function visitScreen(href: string | null): void {
    if (href !== null && shown.value.sheet.screen !== null && props.system === null) {
        router.visit(href, { preserveState: true });
    }
}
</script>

<template>
    <template v-if="system && systemHead">
        <SystemShell :system-head="systemHead">
            <template #header><ArtifactHeader :head="head" :line="shown.line" open="screens" /></template>
            <SystemOverview :overview="system" />
        </SystemShell>
    </template>
    <template v-else>
        <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-page>
            <ArtifactHeader :head="head" :line="shown.line" open="screens">
                <template v-if="shown.play">
                    <PlayButton
                        ref="player"
                        :play="shown.play"
                        :version="shown.line.version"
                        :position="shownSheet.position"
                        :finished-at="shownSheet.playFinishedAt"
                        @still="stage?.enter()"
                    />
                </template>
                <template v-else>
                    <template v-if="shown.playBlocked">
                        <StateBadge class="ml-1" tone="quiet" :label="shown.playBlocked" data-play-blocked />
                    </template>
                    <template v-if="shownSheet.screen?.frame">
                        <IconButton
                            icon="wide"
                            size="lg"
                            round
                            :label="translate('artifacts.frontend.full_screen')"
                            data-full-screen
                            @click="stage?.enter()"
                        />
                    </template>
                </template>
            </ArtifactHeader>
            <ArtifactLine :head="head" :line="shown.line" :title-extensions="titleExtensions">
                <template v-if="shownSheet.allScreensHref !== null">
                    <GhostButton
                        :href="shownSheet.allScreensHref"
                        size="small"
                        preserve-state
                        :class="{ 'bg-sel': isOverview }"
                        data-all-screens
                    >
                        <Icon name="grid" />
                        {{ translate("artifacts.frontend.all_screens") }}
                    </GhostButton>
                </template>
                <template v-if="shownSheet.screen !== null && shownSheet.total > 1">
                    <ScreenPager
                        :position="shownSheet.position"
                        :total="shownSheet.total"
                        :previous-href="shownSheet.previousHref"
                        :next-href="shownSheet.nextHref"
                    />
                </template>
            </ArtifactLine>
            <div class="flex min-h-0 flex-1 flex-col overflow-auto p-4 [container-type:size]" scroll-region>
                <template v-if="shownSheet.rows.length > 0"><ScreenRows :rows="shownSheet.rows" /></template>
                <template v-else-if="shownSheet.screen !== null">
                    <StagedScreen
                        ref="stage"
                        :sheet="shownSheet"
                        :screen="shownSheet.screen"
                        :is-playable="shown.play !== null"
                        @play="player?.press()"
                    />
                </template>
                <template v-else>
                    <EmptyState :title="shownSheet.inProgress ?? translate('artifacts.frontend.none')" />
                </template>
            </div>
        </div>
    </template>
</template>
