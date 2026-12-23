<script setup lang="ts">
import { shallowRef, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import { overlayTarget } from "@shared/overlayLayer";
import { useMediaMatch } from "@shared/useMediaMatch";
import { boxOfWords, WORDS_GAP } from "@shared/wordsBox";

/**
 * A button for the words someone chose in a text, under the end of them. On a touch screen it stands at the bottom of the
 * screen, clear of the menu the system shows at the words. Pressing it leaves the choice of words as it is.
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

const WIDTH = 100;
const TOUCH_SCREEN = "(pointer: coarse)";

// ----------[ State ]----------

const place = shallowRef<Record<string, string>>({});

// ----------[ Composables ]----------

const isTouch = useMediaMatch(TOUCH_SCREEN);

// ----------[ Watchers ]----------

watch(() => props.chosen, placeUnder, { immediate: true });

// ----------[ Methods ]----------

function placeUnder(chosen: Range | null): void {
    if (chosen === null || props.frame === null) return;

    const { clientWidth, scrollTop } = props.frame;
    const box = boxOfWords([...chosen.getClientRects()], props.frame.getBoundingClientRect());

    if (box === null) return;

    const left = Math.max(0, Math.min(box.right - WIDTH / 2, clientWidth - WIDTH));

    place.value = { left: `${left}px`, top: `${box.bottom + scrollTop + WORDS_GAP}px` };
}
</script>

<template>
    <Teleport :to="overlayTarget()" :disabled="!isTouch">
        <template v-if="chosen">
            <div
                class="z-(--z-comment) flex flex-col gap-1"
                :class="isTouch ? 'fixed inset-x-4 bottom-[max(16px,env(safe-area-inset-bottom))]' : 'absolute'"
                :style="isTouch ? undefined : place"
            >
                <SecondaryButton
                    size="small"
                    class="flex-1 shadow-pop pointer-coarse:h-11"
                    v-bind="$attrs"
                    @mousedown.prevent
                    @click="emit('choose')"
                >
                    <Icon :name="icon" :size="14" />
                    {{ label }}
                </SecondaryButton>
                <slot name="after" />
            </div>
        </template>
    </Teleport>
</template>
