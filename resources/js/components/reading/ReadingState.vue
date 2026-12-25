<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";

/**
 * What stands in the middle when there is nothing to read: an icon on a tile, a word or two, what it is about, and the
 * way on.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    title: string;
    detail?: string;
    isFault?: boolean;
    isName?: boolean;
}>();
</script>

<template>
    <div class="flex flex-col items-center text-center" role="status" data-reading-state>
        <span
            class="mb-3.5 grid size-10 place-items-center rounded-field bg-chip"
            :class="isFault ? 'text-danger-text' : 'text-text-2'"
        >
            <Icon :name="icon" :size="18" />
        </span>
        <p class="m-0 text-empty leading-5 text-text">{{ title }}</p>
        <template v-if="detail">
            <p
                class="m-0 mt-0.5 max-w-[42ch] text-body leading-5 [overflow-wrap:anywhere] text-text-3"
                :class="{ 'font-mono': isName }"
            >
                {{ detail }}
            </p>
        </template>
        <div
            class="mt-3.5 flex gap-2 max-[760px]:mt-3 max-[760px]:[&>*]:h-11 max-[760px]:[&>*]:px-4.5 max-[760px]:[&>*]:text-[14px]"
        >
            <slot />
        </div>
    </div>
</template>
