<script setup lang="ts">
import { ref, useId } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * A titled part at the end of a page that stays shut until a user opens it, such as the details of a record.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const contentId = useId();
</script>

<template>
    <section class="border-t border-line">
        <BaseButton
            class="flex w-full items-center gap-1.5 px-6 py-3 text-left font-semibold hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :aria-expanded="isOpen"
            :aria-controls="contentId"
            data-folded-section
            @click="isOpen = !isOpen"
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
