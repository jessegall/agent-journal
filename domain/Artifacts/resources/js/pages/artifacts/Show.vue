<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, shallowRef, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { useReadingKeys } from "@/composables/useReadingKeys";
import { translate } from "@shared/translate";
import type { ReaderTitleExtensionData } from "@generated/types/core";
import type {
    ArtifactHeadData,
    ArtifactLineData,
    ArtifactSheetData,
    SystemHeadData,
    SystemOverviewData,
} from "@generated/types/artifacts";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";
import ScreenFrame from "../../components/ScreenFrame.vue";
import ScreenPager from "../../components/ScreenPager.vue";
import ScreenRows from "../../components/ScreenRows.vue";
import ScreenStage from "../../components/ScreenStage.vue";
import SystemOverview from "../../components/system/SystemOverview.vue";
import SystemShell from "../../components/system/SystemShell.vue";

/**
 * A version of an artifact: one screen in a frame, or every screen in its rows. A newer version that comes while the
 * page is open only says that it is there, and what is shown stays.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    titleExtensions: ReaderTitleExtensionData[];
    sheet: ArtifactSheetData;
    systemHead: SystemHeadData | null;
    system: SystemOverviewData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const shown = shallowRef({ line: props.line, sheet: props.sheet });

// ----------[ Composables ]----------

const page = usePage();

const stage = useTemplateRef<InstanceType<typeof ScreenStage>>("stage");

useReadingKeys({ previous: previousScreen, next: nextScreen }, () => null);

// ----------[ Computed ]----------

const shownSheet = computed(() => shown.value.sheet);

// ----------[ Watchers ]----------

watch(
    () => [page.url, props.line, props.sheet] as const,
    ([url, line, sheet], [oldUrl]) => {
        if (url === oldUrl && line.version !== shown.value.line.version) return;

        shown.value = { line, sheet };
    },
);

// ----------[ Methods ]----------

function previousScreen(): void {
    visitScreen(shown.value.sheet.previousHref);
}

function nextScreen(): void {
    visitScreen(shown.value.sheet.nextHref);
}

function visitScreen(href: string | null): void {
    if (href !== null && shown.value.sheet.screen !== null && props.system === null) {
        router.visit(href, { preserveState: true });
    }
}
</script>

<template>
    <template v-if="system !== null && systemHead !== null">
        <SystemShell :head="head" :line="shown.line" :system-head="systemHead">
            <SystemOverview :overview="system" />
        </SystemShell>
    </template>
    <template v-else>
        <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-page>
            <ArtifactHeader :head="head" :line="shown.line" open="screens">
                <template v-if="shownSheet.screen !== null">
                    <IconButton
                        icon="wide"
                        size="lg"
                        round
                        :label="translate('artifacts.frontend.full_screen')"
                        data-full-screen
                        @click="stage?.enter()"
                    />
                </template>
            </ArtifactHeader>
            <ArtifactLine :head="head" :line="shown.line" :title-extensions="titleExtensions">
                <template v-if="shownSheet.screen !== null && shownSheet.total > 1">
                    <ScreenPager
                        :position="shownSheet.position"
                        :total="shownSheet.total"
                        :previous-href="shownSheet.previousHref"
                        :next-href="shownSheet.nextHref"
                    />
                </template>
            </ArtifactLine>
            <div class="flex min-h-0 flex-1 flex-col overflow-auto p-4" scroll-region>
                <template v-if="shownSheet.rows.length > 0"><ScreenRows :rows="shownSheet.rows" /></template>
                <template v-else-if="shownSheet.screen !== null">
                    <ScreenStage ref="stage" :is-paged="shownSheet.total > 1">
                        <template #default="{ isFull }">
                            <template v-if="shownSheet.screen.frame !== null">
                                <ScreenFrame :frame="shownSheet.screen.frame" :fills="isFull" />
                            </template>
                            <template v-else>
                                <EmptyState :title="shownSheet.screen.line ?? ''" role="status">
                                    <template v-if="shownSheet.screen.tryAgain !== null" #actions>
                                        <PageActionButton :action="shownSheet.screen.tryAgain" class="mt-3" />
                                    </template>
                                </EmptyState>
                            </template>
                        </template>
                        <template #pager>
                            <template v-if="shownSheet.total > 1">
                                <ScreenPager
                                    :position="shownSheet.position"
                                    :total="shownSheet.total"
                                    :previous-href="shownSheet.previousHref"
                                    :next-href="shownSheet.nextHref"
                                />
                            </template>
                        </template>
                    </ScreenStage>
                </template>
                <template v-else><EmptyState :title="translate('artifacts.frontend.none')" /></template>
            </div>
        </div>
    </template>
</template>
