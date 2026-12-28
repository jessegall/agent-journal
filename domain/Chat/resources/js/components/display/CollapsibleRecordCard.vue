<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, provide, ref, useId, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import CardLineIcon from "./CardLineIcon.vue";
import RecordCardValue from "./RecordCardValue.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import TextLink from "@components/text/TextLink.vue";
import { pageComponent } from "@layouts/pageComponents";
import { useCardAction } from "../../chatWriting";
import type { RecordCardData } from "@generated/types/chat";
import type { StateTone } from "@generated/types/core";
import { useShownPaths } from "@shared/shownPath";
import { recordCardOpenKey } from "./recordCardOpen";

/**
 * A record's card that folds to one line: its icon with its state, its kind, its title, which opens the record, one
 * value and what can be done at once. Open, its body stands under it. A changed state colours the card once; its
 * parent draws the frame. In a window it fills the height it is given.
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
const action = useCardAction(() => props.card);
const bodyId = useId();

// ----------[ Computed ]----------

const isDone = computed(() => props.card.status === "ended" && props.card.iconStatus !== "failed");
const isWaiting = computed(() => props.card.value?.isWaitingForViewer === true);
const state = computed(() => (isWaiting.value ? props.card.value?.text : props.card.badge.label));
const toggleLabel = computed(() => `${props.card.label}: ${props.card.title}, ${state.value}`);

// ----------[ Watchers ]----------

watch(() => `${props.card.iconStatus}:${props.card.badge.label}`, wash);

// ----------[ Lifecycle ]----------

provide(recordCardOpenKey, isOpen);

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
            class="sticky top-0 z-1 flex min-h-9 items-start gap-0.5 bg-(--card-ground,var(--bg-2)) pr-2 @max-[480px]:min-h-11 @max-[480px]:pr-1"
        >
            <div
                class="relative flex min-h-9 min-w-0 flex-1 items-center gap-2 py-1.5 pr-2 pl-3 text-small text-text-3 @max-[480px]:min-h-11"
            >
                <BaseButton
                    v-if="card.body"
                    class="absolute inset-0 cursor-pointer focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                    :aria-expanded="isOpen"
                    :aria-controls="bodyId"
                    :aria-label="toggleLabel"
                    data-parent-menu
                    data-record-card-toggle
                    @click="toggle"
                />
                <Icon
                    name="chevron"
                    :size="12"
                    class="pointer-events-none shrink-0 transition-transform duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                    :class="[!card.body && 'invisible', isOpen && 'rotate-90']"
                />
                <CardLineIcon class="pointer-events-none" :card="card" />
                <span
                    class="pointer-events-none max-w-[40%] shrink-0 truncate @max-[480px]:hidden"
                    data-record-card-label
                >
                    {{ card.label }}
                </span>
                <span
                    class="pointer-events-none flex min-w-0 flex-1 text-body"
                    :class="isDone ? 'text-text-2' : 'font-medium text-text'"
                >
                    <Link
                        :href="card.href"
                        class="pointer-events-auto relative min-w-0 truncate rounded-field hover:underline focus-visible:outline-2 focus-visible:outline-focus"
                        :title="shown(card.title)"
                        preserve-scroll
                        preserve-state
                        data-parent-menu
                        data-record-card-line-title
                        :data-record-card-line="card.body ? undefined : ''"
                    >
                        {{ shown(card.title) }}
                    </Link>
                </span>
                <template v-if="card.author">
                    <TextLink
                        :href="card.author.href"
                        :title="card.author.label"
                        variant="quiet"
                        class="relative min-w-0 max-w-[40%] truncate"
                    >
                        {{ card.author.label }}
                    </TextLink>
                </template>
                <template v-if="card.value">
                    <RecordCardValue
                        class="pointer-events-none"
                        :value="card.value"
                        :class="isWaiting && '@max-[480px]:hidden'"
                    />
                </template>
            </div>
            <span class="flex h-9 flex-none items-center gap-0.5 @max-[480px]:h-11">
                <template v-if="action">
                    <PageActionButton class="mr-1 @max-[480px]:h-8" :action="action" data-record-card-action />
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
