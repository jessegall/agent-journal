<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useFold } from "@/composables/useFold";

/**
 * A titled part at the end of a page that stays shut until a user opens it, such as the details of a record.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
}>();

// ----------[ Composables ]----------

const { isOpen, contentId, toggle } = useFold();
</script>

<template>
    <section class="border-t border-line">
        <BaseButton
            class="flex w-full items-center gap-1.5 px-6 py-3 text-left font-semibold hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :aria-expanded="isOpen"
            :aria-controls="contentId"
            data-folded-section
            @click="toggle"
        >
            {{ title }}
            <Icon
                name="chevron"
                :size="12"
                class="text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="{ 'rotate-90': isOpen }"
            />
        </BaseButton>
        <div :id="contentId">
            <template v-if="isOpen"><slot /></template>
        </div>
    </section>
</template>
