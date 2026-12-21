<script setup lang="ts">
import IconBlock from "@components/display/IconBlock.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import type { StateTone } from "@generated/types/core";

/**
 * A panel at the top of a page that says what is wrong and what to do, in red for a fault and in amber for a warning,
 * with the action that fixes it.
 */

// ----------[ Setup ]----------

defineProps<{
    isDanger?: boolean;
    tone?: StateTone;
    title: string;
    text: string;
}>();
</script>

<template>
    <div
        class="rounded-card border px-4 py-3.5 text-body"
        :class="
            isDanger || tone === 'danger'
                ? 'border-danger-line bg-danger-soft'
                : tone === 'warn'
                  ? 'border-tone-warn/40 bg-bg-2'
                  : 'border-border-2 bg-bg-2'
        "
        :role="isDanger || tone === 'danger' ? 'alert' : 'status'"
        data-notice-panel
    >
        <IconBlock>
            <template #icon>
                <template v-if="tone === 'busy'"><Spinner size="md" /></template>
                <template v-else>
                    <span
                        :class="
                            isDanger || tone === 'danger'
                                ? 'text-danger'
                                : tone && tone !== 'warn'
                                  ? 'text-text-3'
                                  : 'text-tone-warn'
                        "
                    >
                        <Icon name="help" :size="16" />
                    </span>
                </template>
            </template>
            <p class="font-semibold text-text" :class="{ 'wrap-anywhere': tone }">{{ title }}</p>
            <p class="text-text-2" :class="{ 'wrap-anywhere text-pretty': tone }">{{ text }}</p>
            <slot name="body" />
            <template v-if="$slots.default" #end><slot /></template>
        </IconBlock>
    </div>
</template>
