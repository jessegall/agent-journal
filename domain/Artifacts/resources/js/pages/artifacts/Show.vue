<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { shallowRef, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { useReadingKeys } from "@/composables/useReadingKeys";
import { translate } from "@shared/translate";
import type { ReaderTitleExtensionData } from "@generated/types/core";
import type { ArtifactHeadData, ArtifactLineData, ArtifactSheetData, SystemPageData } from "@generated/types/artifacts";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";
import ScreenFrame from "../../components/ScreenFrame.vue";
import ScreenPager from "../../components/ScreenPager.vue";
import ScreenRows from "../../components/ScreenRows.vue";
import ScreenStage from "../../components/ScreenStage.vue";
import SystemOverview from "../../components/system/SystemOverview.vue";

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
    system: SystemPageData | null;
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
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-page>
        <ArtifactHeader :head="head" :line="shown.line" open="screens">
            <IconButton
                v-if="shown.sheet.screen !== null"
                icon="wide"
                size="lg"
                round
                :label="translate('artifacts.frontend.full_screen')"
                data-full-screen
                @click="stage?.enter()"
            />
        </ArtifactHeader>
        <SystemOverview v-if="system !== null" :system="system" />
        <ArtifactLine v-else :head="head" :line="shown.line" :title-extensions="titleExtensions">
            <ScreenPager
                v-if="shown.sheet.screen !== null && shown.sheet.total > 1"
                :position="shown.sheet.position"
                :total="shown.sheet.total"
                :previous-href="shown.sheet.previousHref"
                :next-href="shown.sheet.nextHref"
            />
        </ArtifactLine>
        <div v-if="system === null" class="flex min-h-0 flex-1 flex-col overflow-auto p-4" scroll-region>
            <ScreenRows v-if="shown.sheet.rows.length > 0" :rows="shown.sheet.rows" />
            <ScreenStage v-else-if="shown.sheet.screen !== null" ref="stage" :is-paged="shown.sheet.total > 1">
                <template #default="{ isFull }">
                    <ScreenFrame
                        v-if="shown.sheet.screen.frame !== null"
                        :frame="shown.sheet.screen.frame"
                        :fills="isFull"
                    />
                    <EmptyState v-else :title="shown.sheet.screen.line ?? ''" role="status">
                        <template v-if="shown.sheet.screen.tryAgain !== null" #actions>
                            <PageActionButton :action="shown.sheet.screen.tryAgain" class="mt-3" />
                        </template>
                    </EmptyState>
                </template>
                <template #pager>
                    <ScreenPager
                        v-if="shown.sheet.total > 1"
                        :position="shown.sheet.position"
                        :total="shown.sheet.total"
                        :previous-href="shown.sheet.previousHref"
                        :next-href="shown.sheet.nextHref"
                    />
                </template>
            </ScreenStage>
            <EmptyState v-else :title="translate('artifacts.frontend.none')" />
        </div>
    </div>
</template>
