<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";
import type { PickedRule } from "../../composables/findingSelection";

/**
 * The rules of the findings that are given, each with its skill and how many findings it has.
 */

// ----------[ Setup ]----------

defineProps<{
    rules: readonly PickedRule[];
}>();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <span class="field-label">{{ translate("plugins.frontend.findings.findings") }}</span>
        <ul
            class="m-0 max-h-64 list-none divide-y divide-line overflow-y-auto rounded-field border border-border-2 p-0"
        >
            <template v-for="rule in rules" :key="rule.value">
                <li class="flex min-h-9.5 items-center gap-2.5 px-3 text-body text-text">
                    <span class="truncate" :title="rule.label">{{ rule.label }}</span>
                    <template v-if="rule.skill">
                        <span class="flex min-w-0 items-center gap-1.75 text-text-3">
                            <Icon name="book" :size="13" class="flex-none" />
                            <span class="truncate">{{ rule.skill }}</span>
                        </span>
                    </template>
                    <span class="ml-auto font-medium tabular-nums">{{ numberText(rule.count) }}</span>
                </li>
            </template>
        </ul>
    </div>
</template>
