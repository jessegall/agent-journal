<script setup lang="ts">
import { computed, useId } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import CodeLines from "@components/code/CodeLines.vue";
import type { LineLook } from "@components/code/lineLook";
import type { ScriptVersionData } from "@generated/types/scripts";
import { fullDayTime } from "@shared/format";

/**
 * One version in the Versions tab: its number, who saved it and when, and, when open, its text with the lines that are
 * new against the version before it marked.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    version: ScriptVersionData;
    isOpen: boolean;
    title: string;
    currentLabel: string;
}>();

const emit = defineEmits<{
    toggle: [];
}>();

// ----------[ Composables ]----------

const textId = useId();

// ----------[ Computed ]----------

const savedTime = computed(() => props.version.savedAt && fullDayTime(props.version.savedAt, new Date()));

const looks = computed(() => {
    const before = new Set(props.version.sourceBefore?.split("\n") ?? []);
    const changed = props.version.source
        .split("\n")
        .map((text, index): [number, LineLook] | null => (before.has(text) ? null : [index + 1, { tone: "added" }]));

    return new Map(changed.filter((line) => line !== null));
});
</script>

<template>
    <article class="border-b border-line" :data-script-version="version.number">
        <div class="flex items-center justify-between gap-3">
            <BaseButton
                class="flex min-w-0 flex-1 cursor-pointer flex-col px-4 py-2.5 text-left focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                :aria-expanded="isOpen"
                :aria-controls="textId"
                data-script-version-toggle
                @click="emit('toggle')"
            >
                <span class="text-body font-semibold">{{ title }}</span>
                <span class="max-w-full truncate text-small text-text-3">
                    {{ [version.savedBy, savedTime].filter(Boolean).join(" · ") }}
                </span>
            </BaseButton>
            <template v-if="version.isCurrent">
                <span class="pr-4 text-small text-tone-good">{{ currentLabel }}</span>
            </template>
            <template v-else><slot /></template>
        </div>
        <template v-if="isOpen">
            <CodeLines
                :id="textId"
                class="mx-4 mb-3 rounded-md px-3 py-2 text-small"
                :code="version.source"
                :looks="looks"
            />
        </template>
    </article>
</template>
