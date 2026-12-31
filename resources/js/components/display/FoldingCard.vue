<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref, useId, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import CardLineIcon from "@components/icon/CardLineIcon.vue";
import Icon, { type ShownIconName } from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import type { IconStatus, PageActionData, StateTone } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * A card that folds to one line: its icon with its state, its kind, its title, and what can be done at once. Open, its
 * body stands under it. A changed state colours the card once; its parent draws the frame. In a window it fills the height
 * it is given. What else a place wants to say goes in a slot: a value at the end of the line, facts under the line. A list
 * from edge to edge says with --card-edge where the text of its cards starts and ends.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    title: string;
    href?: string;
    icon: ShownIconName;
    iconStatus?: IconStatus | null;
    isAlwaysMarked?: boolean;
    state: { label: string; tone: StateTone };
    spokenState?: string | null;
    isQuiet?: boolean;
    action?: PageActionData | null;
    hasBody?: boolean;
    isInWindow?: boolean;
}>();

const slots = defineSlots<{
    author?: () => unknown;
    value?: () => unknown;
    facts?: (props: { toggle: () => void }) => unknown;
    controls?: () => unknown;
    default?: () => unknown;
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

const toggleLabel = computed(() => `${props.label}: ${props.title}, ${props.spokenState ?? props.state.label}`);

// ----------[ Watchers ]----------

watch(() => `${props.iconStatus}:${props.state.label}`, wash);

// ----------[ Methods ]----------

function toggle(): void {
    if (props.hasBody) isOpen.value = !isOpen.value;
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
                :class="WASH_TONES[state.tone]"
            />
        </template>
        <div
            class="sticky top-0 z-1 flex min-h-9 items-start gap-0.5 bg-(--card-ground,var(--bg-2)) pr-[calc(var(--card-edge,1rem)-0.5rem)] @max-[480px]:min-h-11 @max-[480px]:pr-[calc(var(--card-edge,0.75rem)-0.5rem)]"
        >
            <div
                class="relative flex min-h-9 min-w-0 flex-1 items-center gap-2 py-1.5 pr-2 pl-(--card-edge,0.75rem) text-small text-text-3 @max-[480px]:min-h-11"
                :class="slots.facts && 'flex-wrap gap-y-0'"
            >
                <template v-if="hasBody">
                    <BaseButton
                        class="absolute inset-0 cursor-pointer focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                        :aria-expanded="isOpen"
                        :aria-controls="bodyId"
                        :aria-label="toggleLabel"
                        data-parent-menu
                        data-record-card-toggle
                        @click="toggle"
                    />
                </template>
                <Icon
                    name="chevron"
                    :size="12"
                    class="pointer-events-none shrink-0 transition-transform duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                    :class="[!hasBody && 'invisible', isOpen && 'rotate-90']"
                />
                <CardLineIcon
                    class="pointer-events-none"
                    :icon="icon"
                    :status="iconStatus"
                    :label="state.label"
                    :is-always-marked="isAlwaysMarked"
                />
                <span
                    class="pointer-events-none max-w-[40%] shrink-0 truncate @max-[480px]:hidden"
                    data-record-card-label
                >
                    {{ label }}
                </span>
                <span
                    class="pointer-events-none flex min-w-0 flex-1 text-body"
                    :class="isQuiet ? 'text-text-2' : 'font-medium text-text'"
                >
                    <template v-if="href">
                        <Link
                            :href="href"
                            class="pointer-events-auto relative min-w-0 truncate rounded-field hover:underline focus-visible:outline-2 focus-visible:outline-focus"
                            :title="shown(title)"
                            preserve-scroll
                            preserve-state
                            data-parent-menu
                            data-record-card-line-title
                            :data-record-card-line="hasBody ? undefined : ''"
                        >
                            {{ shown(title) }}
                        </Link>
                    </template>
                    <template v-else>
                        <span class="min-w-0 truncate" data-record-card-line-title>{{ shown(title) }}</span>
                    </template>
                </span>
                <slot name="author" />
                <slot name="value" />
                <template v-if="slots.facts">
                    <span class="pointer-events-none min-w-0 basis-full truncate pb-0.5 pl-11" data-card-facts>
                        <slot name="facts" :toggle="toggle" />
                    </span>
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
            <slot />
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
