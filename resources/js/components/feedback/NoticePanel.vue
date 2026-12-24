<script setup lang="ts">
import IconBlock from "@components/display/IconBlock.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import type { StateTone } from "@generated/types/core";
import { computed } from "vue";

/**
 * A panel at the top of a page that says what is wrong and what to do, in red for a fault and in amber for a warning,
 * with the action that fixes it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    isDanger?: boolean;
    tone?: StateTone;
    title: string;
    text: string;
}>();

const LOOKS = {
    danger: { panel: "border-danger-line bg-danger-soft", icon: "text-danger", role: "alert" },
    warn: { panel: "border-tone-warn/40 bg-bg-2", icon: "text-tone-warn", role: "status" },
    untoned: { panel: "border-border-2 bg-bg-2", icon: "text-tone-warn", role: "status" },
    calm: { panel: "border-border-2 bg-bg-2", icon: "text-text-3", role: "status" },
};

// ----------[ Computed ]----------

const look = computed(() => {
    if (props.isDanger || props.tone === "danger") return LOOKS.danger;
    if (props.tone === "warn") return LOOKS.warn;

    return props.tone ? LOOKS.calm : LOOKS.untoned;
});
</script>

<template>
    <div
        class="rounded-card border px-4 py-3.5 text-body"
        :class="look.panel"
        :role="look.role"
        data-notice-panel
    >
        <IconBlock>
            <template #icon>
                <template v-if="tone === 'busy'"><Spinner size="md" /></template>
                <template v-else>
                    <span :class="look.icon">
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
