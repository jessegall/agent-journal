<script setup lang="ts">
import ListItem from "@components/list/ListItem.vue";
import type { ScriptCompilationData } from "@generated/types/scripts";
import { translate } from "@shared/translate";

/**
 * The problems of a script, each with the line it stands on.
 */

// ----------[ Setup ]----------

defineProps<{
    compilation: ScriptCompilationData;
}>();

const emit = defineEmits<{
    line: [line: number];
}>();
</script>

<template>
    <ul class="mt-2.5 flex flex-col overflow-hidden rounded-field border border-border-2 bg-bg" data-script-problems>
        <template v-for="problem in compilation.problems" :key="`${problem.line}-${problem.message}`">
            <li>
                <ListItem variant="two" @click="emit('line', problem.line)">
                    <template #title>
                        <span class="whitespace-normal">{{ problem.message }}</span>
                    </template>
                    <template v-if="problem.line > 0" #subline>
                        {{ translate("scripts.frontend.reader.problems.line", { line: problem.line }) }}
                    </template>
                </ListItem>
            </li>
        </template>
    </ul>
</template>
