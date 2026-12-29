<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { shallowRef, watch } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { translate } from "@shared/translate";
import type { ReaderTitleExtensionData } from "@generated/types/core";
import type { ArtifactHeadData, ArtifactLineData, ArtifactSheetData } from "@generated/types/artifacts";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";
import ScreenFrame from "../../components/ScreenFrame.vue";
import ScreenPager from "../../components/ScreenPager.vue";
import ScreenRows from "../../components/ScreenRows.vue";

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
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const shown = shallowRef({ line: props.line, sheet: props.sheet });

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Watchers ]----------

watch(
    () => [page.url, props.line, props.sheet] as const,
    ([url, line, sheet], [oldUrl]) => {
        if (url === oldUrl && line.version !== shown.value.line.version) return;

        shown.value = { line, sheet };
    },
);
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-page>
        <ArtifactHeader :head="head" :line="shown.line" open="screens" />
        <ArtifactLine :head="head" :line="shown.line" :title-extensions="titleExtensions">
            <ScreenPager
                v-if="shown.sheet.screen !== null && shown.sheet.total > 1"
                :position="shown.sheet.position"
                :total="shown.sheet.total"
                :previous-href="shown.sheet.previousHref"
                :next-href="shown.sheet.nextHref"
            />
        </ArtifactLine>
        <div class="flex min-h-0 flex-1 flex-col overflow-auto p-4" scroll-region>
            <ScreenRows v-if="shown.sheet.rows.length > 0" :rows="shown.sheet.rows" />
            <template v-else-if="shown.sheet.screen !== null">
                <ScreenFrame v-if="shown.sheet.screen.frame !== null" :frame="shown.sheet.screen.frame" />
                <EmptyState v-else :title="shown.sheet.screen.line ?? ''" role="status" />
            </template>
            <EmptyState v-else :title="translate('artifacts.frontend.none')" />
        </div>
    </div>
</template>
