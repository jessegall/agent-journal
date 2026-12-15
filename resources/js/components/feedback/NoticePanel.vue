<script setup lang="ts">
import IconBlock from "@components/display/IconBlock.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * A panel at the top of a page that says what is wrong and what to do, in red for a fault and in amber for a warning,
 * with the action that fixes it.
 */

// ----------[ Setup ]----------

defineProps<{
    isDanger?: boolean;
    title: string;
    text: string;
}>();
</script>

<template>
    <div
        class="rounded-card border px-4 py-3.5 text-body"
        :class="isDanger ? 'border-danger-line bg-danger-soft' : 'border-border-2 bg-bg-2'"
        :role="isDanger ? 'alert' : 'status'"
        data-notice-panel
    >
        <IconBlock>
            <template #icon>
                <span :class="isDanger ? 'text-danger' : 'text-tone-warn'"><Icon name="question" :size="16" /></span>
            </template>
            <p class="font-semibold text-text">{{ title }}</p>
            <p class="text-text-2">{{ text }}</p>
            <template v-if="$slots.default" #end><slot /></template>
        </IconBlock>
    </div>
</template>
