<script setup lang="ts">
import { ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import BaseButton from "@components/button/BaseButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import type { ShownCardData } from "@generated/types/questions";
import { isTall } from "./tall";

/**
 * One picture of a question in its card: the whole of it opens large, and it says when it could not be loaded.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    picture: ShownCardData;
    isSmall?: boolean;
}>();

const emit = defineEmits<{
    open: [];
    loaded: [];
}>();

const IS_TALL = isTall(props.picture);

// ----------[ State ]----------

const hasFailed = ref(false);
const tries = ref(0);

// ----------[ Methods ]----------

function retry(): void {
    hasFailed.value = false;
    tries.value++;
}
</script>

<template>
    <div
        v-if="picture.href === null"
        class="flex min-h-20 flex-col items-center justify-center rounded-control border border-dashed border-line-2 p-2 text-center text-small text-text-3"
        data-shown-gone
    >
        {{ translate("questions.frontend.shown.no_longer_available") }}
    </div>
    <div
        v-else-if="hasFailed"
        class="flex min-h-20 flex-col items-center justify-center gap-2 rounded-control border border-dashed border-line-2 p-2"
        data-shown-failed
    >
        <span class="text-small text-text-3">{{ translate("questions.frontend.shown.couldnt_load") }}</span>
        <SecondaryButton size="small" @click="retry">{{ translate("core.frontend.words.try_again") }}</SecondaryButton>
    </div>
    <BaseButton
        v-else
        class="relative mx-auto block max-w-full cursor-zoom-in overflow-hidden"
        :class="{ 'max-h-75 @max-[480px]:max-h-49': IS_TALL }"
        :aria-label="picture.name"
        data-shown-picture
        @click="emit('open')"
    >
        <img
            :key="tries"
            :src="picture.href"
            :alt="picture.name"
            :width="picture.width ?? undefined"
            :height="picture.height ?? undefined"
            class="h-auto max-w-full"
            :class="IS_TALL ? 'w-auto' : 'max-h-75 w-auto object-contain @max-[480px]:max-h-49'"
            @load="emit('loaded')"
            @error="hasFailed = true"
        />
        <span v-if="IS_TALL" class="absolute inset-x-0 bottom-0 h-16 bg-linear-to-t from-bg-2" />
        <span class="pointer-events-none absolute right-1 bottom-1 rounded-control bg-bg/80 p-1 text-text-2">
            <Icon name="wide" />
        </span>
    </BaseButton>
</template>
