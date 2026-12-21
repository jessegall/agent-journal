<script setup lang="ts">
import { computed, ref, useId, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import RecordCardIcon from "./RecordCardIcon.vue";
import RecordCardValue from "./RecordCardValue.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { RecordCardData } from "@generated/types/chat";
import type { StateTone } from "@generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * A record's card that folds to one line with its icon, state, kind, title and one value; open, a long title shows whole and its
 * body, which brings its own padding, stands under it. The buttons given to it stand beside them, `openControls` only
 * while it is open. A changed state colours the card once; its parent draws the frame.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: RecordCardData;
}>();

defineEmits<{
    changed: [];
}>();

const isOpen = defineModel<boolean>("open", { required: true });

const WASH_TONES: Record<StateTone, string> = {
    good: "bg-tone-good",
    warn: "bg-tone-warn",
    danger: "bg-danger",
    busy: "bg-tone-work",
    quiet: "bg-text-4",
    waiting: "bg-tone-warn",
};

// ----------[ State ]----------

const washes = ref(0);

// ----------[ Composables ]----------

const { shown } = useShownPaths();

const bodyId = useId();

// ----------[ Computed ]----------

const toggleLabel = computed(() => `${props.card.label}: ${props.card.title}, ${props.card.badge.label}`);

// ----------[ Watchers ]----------

watch(() => `${props.card.iconStatus}:${props.card.badge.label}`, wash);

// ----------[ Methods ]----------

function toggle(): void {
    isOpen.value = !isOpen.value;
}

function wash(): void {
    washes.value += 1;
}
</script>

<template>
    <article class="relative overflow-clip" :data-card-open="isOpen || undefined" data-record-card>
        <template v-if="washes">
            <span
                :key="washes"
                class="record-card-wash pointer-events-none absolute inset-0 z-2"
                :class="WASH_TONES[card.badge.tone]"
            />
        </template>
        <div class="sticky top-0 z-1 flex min-h-[34px] items-start gap-1 bg-bg-2 pr-2">
            <BaseButton
                class="flex min-h-[34px] min-w-0 flex-1 items-center gap-1.5 py-1 pr-1.5 pl-3 text-left text-small text-text-3 hover:text-text-2"
                :aria-expanded="isOpen"
                :aria-controls="bodyId"
                :aria-label="toggleLabel"
                data-record-card-toggle
                @click="toggle"
            >
                <Icon
                    name="chevron"
                    :size="12"
                    class="shrink-0 transition-transform duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                    :class="isOpen && 'rotate-90'"
                />
                <RecordCardIcon :card="card" />
                <span class="max-w-[40%] shrink-0 truncate @max-[480px]:hidden">{{ card.label }}</span>
                <span
                    class="min-w-0 flex-1 text-body font-medium text-text"
                    :class="isOpen ? 'text-pretty [overflow-wrap:anywhere]' : 'truncate'"
                    data-record-card-line-title
                >
                    {{ shown(card.title) }}
                </span>
                <template v-if="card.value">
                    <RecordCardValue :value="card.value" />
                </template>
            </BaseButton>
            <span
                class="grid h-[34px] transition-[grid-template-columns,opacity] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                :class="isOpen ? 'grid-cols-[1fr] opacity-100' : 'grid-cols-[0fr] opacity-0'"
                :inert="!isOpen"
            >
                <span class="flex min-w-0 items-center gap-1 overflow-hidden"><slot name="openControls" /></span>
            </span>
            <span class="flex h-[34px] flex-none items-center gap-1"><slot name="controls" /></span>
        </div>
        <FoldRegion :id="bodyId" :is-open="isOpen">
            <template v-if="card.body">
                <component :is="pageComponent(card.body)" :card="card" @changed="$emit('changed')" />
            </template>
        </FoldRegion>
    </article>
</template>

<style>
.record-card-wash {
    opacity: 0;
    animation: record-card-wash 960ms var(--ease-journal);
}

@keyframes record-card-wash {
    from {
        opacity: 0.14;
    }
}
</style>
