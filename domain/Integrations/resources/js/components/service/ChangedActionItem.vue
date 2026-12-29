<script setup lang="ts">
import { ref } from "vue";
import ActionOpener from "./ActionOpener.vue";
import type { ChangedActionData, LineChange } from "@generated/types/integrations";

/**
 * An action in the review of a change: its name, where its request goes and what became of it. Opened, it shows what
 * differs, the old struck through above the new.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    action: ChangedActionData;
}>();

const SPACE = "\u00a0";

const STYLES: Record<LineChange, string> = {
    added: "added-words px-0.5",
    removed: "removed-words px-0.5",
    kept: "",
};

// ----------[ State ]----------

const isOpen = ref(props.action.isOpen);
</script>

<template>
    <li class="flex items-start gap-3 px-3 py-2" :data-changed-action="action.key">
        <div class="flex min-w-0 flex-1 flex-col">
            <span class="truncate text-field" :class="action.isRemoved ? 'text-text-3' : 'text-text'">
                {{ action.label }}
            </span>
            <span class="truncate text-text-3">
                <span class="font-mono text-meta">{{ action.request }}</span>
                <template v-if="action.runs">
                    <span class="text-small">{{ SPACE }}· {{ action.runs }}</span>
                </template>
            </span>
            <template v-if="isOpen">
                <div class="flex flex-col gap-1.5 pt-2 pb-0.5 text-small text-text-2" data-action-details>
                    <template v-for="line in action.lines" :key="`${line.change} ${line.name} ${line.text}`">
                        <p class="m-0 wrap-anywhere">
                            <span :class="STYLES[line.change]">
                                <template v-if="line.name">
                                    <span class="font-mono text-meta">{{ line.name }}</span>
                                    {{ SPACE }}
                                </template>
                                {{ line.text }}
                            </span>
                        </p>
                    </template>
                </div>
            </template>
        </div>
        <template v-if="action.change">
            <span class="flex-none pt-0.5 text-small" :class="action.isRemoved ? 'text-text-3' : 'text-text'">
                {{ action.change }}
            </span>
        </template>
        <template v-if="action.lines.length > 0"><ActionOpener v-model="isOpen" :name="action.label" /></template>
        <template v-else><span class="size-6 flex-none"></span></template>
    </li>
</template>
