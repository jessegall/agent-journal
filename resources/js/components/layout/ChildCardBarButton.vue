<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChildCardBadgeData, ChildCardData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * The button of a floating card in the bar of its page: its icon with a number, and a mark in its corner while something
 * in the card waits for the viewer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: ChildCardData;
    badge?: ChildCardBadgeData;
    isOpen: boolean;
}>();

// ----------[ Computed ]----------

const count = computed(() => props.badge?.count ?? 0);
const needsViewer = computed(() => props.badge?.needsViewer === true);

const label = computed(() =>
    [
        props.card.label,
        count.value > 0 ? String(count.value) : "",
        needsViewer.value ? translate("core.frontend.layout.child_card_button.needs_you") : "",
    ]
        .filter(Boolean)
        .join(" · "),
);
</script>

<template>
    <BaseButton
        class="relative inline-flex h-7 min-w-7 items-center justify-center gap-1.5 rounded-full text-field text-text-3 tabular-nums hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text pointer-coarse:before:absolute pointer-coarse:before:inset-x-0 pointer-coarse:before:-inset-y-2 pointer-coarse:before:content-['']"
        :class="{ 'px-2': count > 0, 'max-[760px]:hidden': !card.staysOnPhone }"
        :aria-label="label"
        :title="label"
        aria-haspopup="dialog"
        :aria-expanded="isOpen"
        data-child-card-button
    >
        <Icon :name="card.icon" :size="16" />
        <template v-if="count > 0">
            <span data-child-card-count>{{ count }}</span>
        </template>
        <template v-if="needsViewer">
            <span class="absolute top-0 right-0 size-2 rounded-full bg-tone-warn" data-child-card-mark />
        </template>
    </BaseButton>
</template>
