<script setup lang="ts">
import { useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { isOverlayFrame } from "@shared/overlay";
import { translate } from "@shared/translate";
import { useFullScreen } from "../composables/useFullScreen";
import { useKeysBackFromFrame } from "../composables/useKeysBackFromFrame";

/**
 * The place of an open screen, which can take the whole screen with a quiet bar at the bottom right. The frame inside
 * stays where it is, as moving it would load it again.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    isPaged?: boolean;
}>();

defineSlots<{
    default(props: { isFull: boolean }): unknown;
    pager(): unknown;
}>();

// ----------[ State ]----------

const stage = useTemplateRef<HTMLElement>("stage");

// ----------[ Composables ]----------

const { isFull, enter, leave } = useFullScreen(stage);

// ----------[ Lifecycle ]----------

useKeysBackFromFrame(stage, () => props.isPaged === true || isFull.value || isOverlayFrame());

// ----------[ Exports ]----------

defineExpose({
    enter,
});
</script>

<template>
    <div
        ref="stage"
        class="flex flex-1 flex-col"
        :class="{ 'fixed inset-0 z-(--z-dialog) bg-bg': isFull }"
        data-screen-stage
    >
        <slot :is-full="isFull" />
        <template v-if="isFull">
            <div
                class="absolute right-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] flex items-center gap-1 rounded-full border border-border-1 bg-bg px-1.5 py-1 text-body opacity-40 transition-opacity focus-within:opacity-100 hover:opacity-100"
                data-full-screen-bar
                data-holds-escape
            >
                <slot name="pager" />
                <IconButton
                    icon="restore"
                    size="sm"
                    :tooltip="false"
                    :label="translate('artifacts.frontend.exit_full_screen')"
                    :title="translate('artifacts.frontend.exit_full_screen')"
                    data-full-screen-exit
                    @click="leave"
                />
            </div>
        </template>
    </div>
</template>
