<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import Spinner from "@components/feedback/Spinner.vue";
import CommandNames from "./CommandNames.vue";
import { blockMarkOf } from "../../exports/blockMark";
import type { StateTone } from "@generated/types/core";
import type { ImageBlockData } from "@generated/types/toolkits";

/**
 * The toolkit's name leading to its page, its mark, its commands and its note.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: ImageBlockData;
    isAdded: boolean;
}>();

const MARKS: Record<StateTone, string> = {
    good: "text-tone-good",
    warn: "text-tone-warn",
    danger: "text-danger",
    busy: "text-tone-work",
    quiet: "text-text-3",
    waiting: "text-text-3",
};

// ----------[ Computed ]----------

const mark = computed(() => blockMarkOf(props.block, props.isAdded));
</script>

<template>
    <div class="min-w-0 flex-1 pt-0.5">
        <p class="flex items-baseline gap-2 text-body">
            <component
                :is="block.href ? Link : 'span'"
                :href="block.href || undefined"
                class="font-medium text-text"
                draggable="false"
            >
                {{ block.name }}
            </component>
            <template v-if="mark">
                <span class="inline-flex items-center gap-1.5 text-small" :class="MARKS[mark.tone]" data-block-mark>
                    <template v-if="block.isBusy && !isAdded"><Spinner class="size-2.5!" /></template>
                    {{ mark.label }}
                </span>
            </template>
        </p>
        <CommandNames :commands="block.commands" />
        <template v-if="block.note">
            <p class="mt-1 text-small" :class="block.isClashing ? 'text-danger' : 'text-text-3'" data-block-note>
                {{ block.note }}
            </p>
        </template>
    </div>
</template>
