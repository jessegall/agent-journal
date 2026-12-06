<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import type { LabelTone } from "@domain/chat/components/display/ToneLabel.vue";

/**
 * One clickable line in the chat: an icon in its tone, its text and a chevron, with bold parts stronger; a spinner
 * stands in for the icon while what the line names is under way. A line that opens something says whether it is
 * open, turning its chevron a quarter, which stands still under reduced motion.
 */
withDefaults(
    defineProps<{
        icon: IconName;
        tone?: LabelTone;
        isBusy?: boolean;
        expanded?: boolean;
        controls?: string;
    }>(),
    { tone: "muted", isBusy: false, expanded: undefined, controls: undefined },
);

const ICON_TONES: Record<LabelTone, string> = {
    neutral: "",
    muted: "",
    note: "text-tone-work",
    good: "text-tone-good",
    warn: "text-tone-warn",
    danger: "text-danger",
};
</script>

<template>
    <Button
        variant="bare"
        :aria-expanded="expanded"
        :aria-controls="controls"
        :aria-busy="isBusy || undefined"
        class="inline-flex w-fit cursor-pointer items-center gap-1.75 border-0 bg-transparent p-0 text-left text-badge text-text-3 transition-colors duration-(--duration-hover) hover:text-text-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus motion-reduce:transition-none [&_b]:font-medium [&_b]:text-text-2 [&_strong]:font-medium [&_strong]:text-text-2"
    >
        <template v-if="isBusy">
            <span class="inline-grid size-3.5 shrink-0 place-items-center" data-line-busy><Spinner /></span>
        </template>
        <template v-else>
            <Icon :name="icon" :size="14" class="shrink-0" :class="ICON_TONES[tone]" />
        </template>
        <span class="min-w-0"><slot /></span>
        <span
            aria-hidden="true"
            class="inline-flex shrink-0 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
            :class="{ 'rotate-90': expanded }"
        >
            <Icon name="chevron" :size="12" />
        </span>
    </Button>
</template>
