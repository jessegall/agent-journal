<script setup lang="ts">
import { computed } from "vue";
import { translate } from "@shared/translate";
import type { SystemChangesData } from "@generated/types/artifacts";
import { diffBlocks } from "./diffBlocks";

/**
 * What a newer version of the rules changed: the colours, the components and the lines.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    changes: SystemChangesData;
}>();

// ----------[ Computed ]----------

const blocks = computed(() => diffBlocks(props.changes.lines));
</script>

<template>
    <article class="max-w-180" data-system-changes>
        <h1 class="m-0 text-stat font-semibold">{{ changes.title }}</h1>
        <ul class="mt-3.5 mb-6">
            <li class="flex min-h-9 items-center border-t border-line">
                <span class="flex-1">{{ translate("artifacts.frontend.system.rules") }}</span>
                <span class="text-text-3">{{ changes.summary }}</span>
            </li>
            <template v-for="colour in changes.colours" :key="colour.name">
                <li class="flex min-h-9 items-center gap-2 border-t border-line">
                    <span class="min-w-0 flex-1 truncate">{{ colour.name }}</span>
                    <i class="size-4.5 rounded-badge" :style="{ background: colour.before }" />
                    <span class="font-mono text-meta text-text-3">{{ colour.before }}</span>
                    <span class="text-text-3">→</span>
                    <i class="size-4.5 rounded-badge" :style="{ background: colour.after }" />
                    <span class="font-mono text-meta text-text-3">{{ colour.after }}</span>
                </li>
            </template>
            <template v-for="component in changes.components" :key="component.label">
                <li class="flex min-h-9 items-center border-t border-line">
                    <span class="flex-1">{{ component.label }}</span>
                    <span class="text-text-3">{{ component.value }}</span>
                </li>
            </template>
        </ul>
        <template v-for="(block, at) in blocks" :key="at">
            <template v-if="'same' in block">
                <p class="my-3 text-small text-text-3">
                    {{ translate("artifacts.frontend.system.same", { count: block.same }) }}
                </p>
            </template>
            <template v-else-if="block.line.type === 'heading'">
                <h3 class="mt-4 mb-1 text-empty font-semibold">
                    {{ block.line.text }}
                </h3>
            </template>
            <template v-else>
                <p class="my-1 text-editor">
                    <template v-if="block.line.type === 'item'"><span>•</span></template>
                    <span
                        class="rounded-badge px-1"
                        :class="{
                            'bg-tone-good/15': block.line.change === 'added',
                            'bg-danger-soft line-through': block.line.change === 'removed',
                        }"
                        :data-change="block.line.change ?? undefined"
                    >
                        {{ block.line.text }}
                    </span>
                </p>
            </template>
        </template>
    </article>
</template>
