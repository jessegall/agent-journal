<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import type { ExampleTabData } from "@generated/types/automation";
import { translate } from "@shared/translate";

/**
 * The tabs above the examples: round, with a background behind the chosen one.
 */

// ----------[ Setup ]----------

defineProps<{
    tabs: ExampleTabData[];
}>();

const chosen = defineModel<ExampleTabData["key"]>({ required: true });
</script>

<template>
    <div
        role="group"
        :aria-label="translate('automation.frontend.start.examples')"
        class="flex gap-0.5 overflow-x-auto [scrollbar-width:none]"
    >
        <template v-for="tab in tabs" :key="tab.key">
            <BaseButton
                :aria-pressed="chosen === tab.key"
                class="h-7 flex-none rounded-full px-3 text-field text-text-3 transition-colors hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-pressed:bg-sel aria-pressed:font-medium aria-pressed:text-text pointer-coarse:h-11 pointer-coarse:min-w-11"
                :data-example-tab="tab.key"
                @click="chosen = tab.key"
            >
                {{ tab.label }}
            </BaseButton>
        </template>
    </div>
</template>
