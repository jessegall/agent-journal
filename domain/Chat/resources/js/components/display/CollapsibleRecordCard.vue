<script setup lang="ts">
import { computed, ref, useId, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import CardLineIcon from "./CardLineIcon.vue";
import RecordCardValue from "./RecordCardValue.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { RecordCardData } from "@generated/types/chat";
import type { StateTone } from "@generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * A record's card that folds to one line: its icon with its state, its kind, its title, one value, what can be done at
 * once and the controls given to it. Open, a long title wraps and its body, which brings its own padding, stands under it.
 * A changed state colours the card once; its parent draws the frame. In a window it fills the height it is given.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: RecordCardData;
    isInWindow?: boolean;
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

const isDone = computed(() => props.card.status === "ended" && props.card.iconStatus !== "failed");
const isWaiting = computed(() => props.card.value?.tone === "waiting");
const state = computed(() => (isWaiting.value ? props.card.value?.text : props.card.badge.label));
const toggleLabel = computed(() => `${props.card.label}: ${props.card.title}, ${state.value}`);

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
    <article
        class="relative overflow-clip"
        :class="isInWindow && 'flex min-h-full flex-col'"
        :data-card-open="isOpen || undefined"
        :data-card-window="isInWindow || undefined"
        data-record-card
    >
        <template v-if="washes">
            <span
                :key="washes"
                class="record-card-wash pointer-events-none absolute inset-0 z-2"
                :class="WASH_TONES[card.badge.tone]"
            />
        </template>
        <div
            class="sticky top-0 z-1 flex min-h-9 items-start gap-0.5 bg-bg-2 pr-2 @max-[480px]:min-h-11 @max-[480px]:pr-1"
        >
            <BaseButton
                class="flex min-h-9 min-w-0 flex-1 cursor-pointer items-center gap-2 py-1.5 pr-2 pl-3 text-left text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus @max-[480px]:min-h-11"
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
                <CardLineIcon :card="card" />
                <span class="max-w-[40%] shrink-0 truncate @max-[480px]:hidden">{{ card.label }}</span>
                <span
                    class="flex min-w-0 flex-1 items-center gap-2"
                    :class="isOpen && '@max-[480px]:flex-col @max-[480px]:items-start @max-[480px]:gap-0'"
                >
                    <span
                        class="min-w-0 flex-1 text-body"
                        :class="[
                            isOpen ? 'text-pretty [overflow-wrap:anywhere]' : 'truncate',
                            isDone ? 'text-text-2' : 'font-medium text-text',
                        ]"
                        data-record-card-line-title
                    >
                        {{ shown(card.title) }}
                    </span>
                    <template v-if="card.value">
                        <RecordCardValue :value="card.value" :class="isWaiting && '@max-[480px]:hidden'" />
                    </template>
                </span>
            </BaseButton>
            <span class="flex h-9 flex-none items-center gap-0.5 @max-[480px]:h-11">
                <template v-if="card.action">
                    <PageActionButton class="mr-1 @max-[480px]:h-8" :action="card.action" data-record-card-action />
                </template>
                <slot name="controls" />
            </span>
        </div>
        <FoldRegion :id="bodyId" :is-open="isOpen" :class="isInWindow && isOpen && 'relative flex-1'">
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
