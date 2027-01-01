<script setup lang="ts">
import { computed, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import { translate } from "@shared/translate";

/**
 * What an agent still works on, blurred and out of reach, with a line that says who works on it. A press shows it
 * anyway; without a line it stands as it is.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: string | null;
}>();

// ----------[ State ]----------

const isRevealed = ref(false);

// ----------[ Computed ]----------

const isVeiled = computed(() => props.line !== null && !isRevealed.value);

// ----------[ Watchers ]----------

watch(
    () => props.line,
    (line) => line === null && (isRevealed.value = false),
);
</script>

<template>
    <div class="relative flex min-h-0 w-full flex-col" :class="{ 'overflow-hidden': isVeiled }">
        <div
            class="flex min-h-0 w-full flex-1 flex-col"
            :class="{ 'pointer-events-none blur-md select-none': isVeiled }"
            :inert="isVeiled"
            data-in-progress-content
        >
            <slot />
        </div>
        <template v-if="isVeiled">
            <div
                class="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-bg/40 p-2 text-center"
                role="status"
                data-in-progress
            >
                <span class="text-small font-medium text-text">{{ line }}</span>
                <GhostButton size="small" @click.prevent.stop="isRevealed = true">
                    {{ translate("artifacts.frontend.show_anyway") }}
                </GhostButton>
            </div>
        </template>
    </div>
</template>
