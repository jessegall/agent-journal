<script setup lang="ts">
import { useTemplateRef } from "vue";
import type { ArtifactSheetData, ShownScreenData } from "@generated/types/artifacts";
import ScreenPager from "./ScreenPager.vue";
import ScreenStage from "./ScreenStage.vue";
import StagedPicture from "./StagedPicture.vue";

/**
 * The open screen on its stage, which can fill the window: its picture, with Play over it when it can be played, or why
 * there is no picture yet, and the way to the screens beside it.
 */

// ----------[ Setup ]----------

defineProps<{
    sheet: ArtifactSheetData;
    screen: ShownScreenData;
    isPlayable: boolean;
}>();

const emit = defineEmits<{
    play: [];
}>();

// ----------[ State ]----------

const stage = useTemplateRef<InstanceType<typeof ScreenStage>>("stage");

// ----------[ Methods ]----------

function enter(): void {
    stage.value?.enter();
}

// ----------[ Exports ]----------

defineExpose({
    enter,
});
</script>

<template>
    <ScreenStage ref="stage" :is-paged="sheet.total > 1">
        <template #default="{ isFull }">
            <StagedPicture
                :screen="screen"
                :is-full="isFull"
                :is-playable="isPlayable"
                @play="emit('play')"
            />
        </template>
        <template #pager>
            <template v-if="sheet.total > 1">
                <ScreenPager
                    :position="sheet.position"
                    :total="sheet.total"
                    :previous-href="sheet.previousHref"
                    :next-href="sheet.nextHref"
                />
            </template>
        </template>
    </ScreenStage>
</template>
