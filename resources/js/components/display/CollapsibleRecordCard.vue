<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref, useId, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import RecordCardIcon from "@components/display/RecordCardIcon.vue";
import RecordCardValue from "@components/display/RecordCardValue.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { RecordCardData, StateTone } from "@/generated/types/core";

/**
 * A record's card that folds to one line: its icon with its state as a mark, what it is called, its title while folded
 * and its one value, which together open and fold it. The place's own buttons stand beside them, `openControls` only
 * while it is open. A change of its record's state washes the card in the state's colour once. The place that shows
 * it draws its frame.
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

const bodyId = useId();

// ----------[ Computed ]----------

const toggleLabel = computed(() => `${props.card.label}: ${props.card.title}, ${props.card.badge.label}`);

// ----------[ Watchers ]----------

watch(() => `${props.card.mark}:${props.card.badge.label}`, wash);

// ----------[ Methods ]----------

function toggle(): void {
    isOpen.value = !isOpen.value;
}

function wash(): void {
    washes.value += 1;
}
</script>

<template>
    <article class="relative overflow-hidden" :data-card-open="isOpen || undefined" data-record-card>
        <template v-if="washes">
            <span
                :key="washes"
                class="record-card-wash pointer-events-none absolute inset-0"
                :class="WASH_TONES[card.badge.tone]"
            />
        </template>
        <div class="flex h-[34px] items-center gap-1 pr-2">
            <BaseButton
                class="flex h-full min-w-0 flex-1 items-center gap-1.5 pr-1.5 pl-3 text-left text-small text-text-3 hover:text-text-2"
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
                    class="min-w-0 flex-1 truncate text-body font-medium text-text transition-opacity duration-(--duration-hover) ease-journal motion-reduce:transition-none"
                    :class="isOpen ? 'opacity-0' : 'opacity-100 delay-[60ms]'"
                    data-record-card-line-title
                >
                    {{ card.title }}
                </span>
                <template v-if="card.value">
                    <RecordCardValue :value="card.value" />
                </template>
            </BaseButton>
            <span
                class="grid transition-[grid-template-columns,opacity] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                :class="isOpen ? 'grid-cols-[1fr] opacity-100' : 'grid-cols-[0fr] opacity-0'"
                :inert="!isOpen"
            >
                <span class="flex min-w-0 items-center gap-1 overflow-hidden"><slot name="openControls" /></span>
            </span>
            <slot name="controls" />
        </div>
        <FoldRegion :id="bodyId" :is-open="isOpen">
            <div class="flex flex-col gap-2 px-3 pb-3">
                <p class="text-body font-medium text-text">
                    <Link :href="card.href" class="hover:underline" data-record-card-title>{{ card.title }}</Link>
                </p>
                <template v-if="card.body">
                    <component :is="pageComponent(card.body)" :card="card" @changed="$emit('changed')" />
                </template>
            </div>
        </FoldRegion>
    </article>
</template>
