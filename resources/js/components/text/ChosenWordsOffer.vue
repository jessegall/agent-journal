<script setup lang="ts">
import { shallowRef, useTemplateRef, watch } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import { overlayTarget } from "@shared/overlayLayer";
import { useMediaMatch } from "@shared/useMediaMatch";
import { boxOfWords, WORDS_GAP } from "@shared/wordsBox";
import ChosenWordsButton from "./ChosenWordsButton.vue";

/**
 * What to do with the words someone chose in a text, in one bar under the end of them. On a touch screen it stands at the
 * bottom of the screen, clear of the menu the system shows at the words. Pressing a button leaves the choice of words as
 * it is.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chosen: Range | null;
    frame: HTMLElement | null;
    icon: IconName;
    label: string;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    choose: [];
}>();

const TOUCH_SCREEN = "(pointer: coarse)";

// ----------[ State ]----------

const place = shallowRef<Record<string, string>>({});
const bar = useTemplateRef<HTMLElement>("bar");

// ----------[ Composables ]----------

const isTouch = useMediaMatch(TOUCH_SCREEN);

// ----------[ Watchers ]----------

watch(() => props.chosen, placeUnder, { immediate: true, flush: "post" });

// ----------[ Methods ]----------

function placeUnder(chosen: Range | null): void {
    if (chosen === null || props.frame === null) return;

    const { clientWidth, scrollTop } = props.frame;
    const box = boxOfWords([...chosen.getClientRects()], props.frame.getBoundingClientRect());

    if (box === null) return;

    const width = bar.value?.offsetWidth ?? 0;
    const left = Math.max(0, Math.min(box.right - width / 2, clientWidth - width));

    place.value = { left: `${left}px`, top: `${box.bottom + scrollTop + WORDS_GAP}px` };
}
</script>

<template>
    <Teleport :to="overlayTarget()" :disabled="!isTouch">
        <template v-if="chosen">
            <div
                ref="bar"
                class="z-(--z-comment) flex gap-0.5 rounded-[10px] border border-border-2 bg-raised p-1 shadow-pop"
                :class="
                    isTouch
                        ? 'fixed inset-x-4 bottom-[max(16px,env(safe-area-inset-bottom))] flex-col'
                        : 'absolute w-max items-center'
                "
                :style="isTouch ? undefined : place"
            >
                <ChosenWordsButton v-bind="$attrs" :icon="icon" :label="label" @choose="emit('choose')" />
                <slot name="after" />
            </div>
        </template>
    </Teleport>
</template>
