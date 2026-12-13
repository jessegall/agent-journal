<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import ScriptProblems from "./ScriptProblems.vue";
import type { ScriptCompilationData } from "@generated/types/scripts";
import { translate } from "@shared/translate";

/**
 * The editor's Check tab: whether the script is right, or each problem with its line. Choosing a problem goes to its line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    compilation: ScriptCompilationData;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    line: [line: number];
}>();

// ----------[ Computed ]----------

const problemCount = computed(() => props.compilation.problems.length);

const title = computed(() => {
    if (problemCount.value === 0) return translate("scripts.frontend.reader.compilation_panel.no_problems_found");

    return problemCount.value === 1 ? "1 problem" : `${problemCount.value} problems`;
});
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto" data-script-compilation>
        <section class="p-4">
            <h3 class="mb-2 text-body font-semibold">
                {{ translate("scripts.frontend.reader.compilation_panel.check") }}
            </h3>
            <div class="flex gap-2 text-field" :class="problemCount === 0 ? 'text-tone-good' : 'text-danger'">
                <Icon :name="problemCount === 0 ? 'tick' : 'warning'" :size="14" class="mt-px flex-none" />
                <div class="flex flex-col gap-0.5">
                    <span class="font-medium" :data-script-no-problems="problemCount === 0 ? '' : undefined">
                        {{ title }}
                    </span>
                    <span class="text-small text-text-2">
                        {{
                            problemCount === 0
                                ? translate("scripts.frontend.reader.compilation_panel.what_runs_is_what")
                                : translate("scripts.frontend.reader.compilation_panel.your_text_is_kept")
                        }}
                    </span>
                </div>
            </div>
            <template v-if="problemCount > 0">
                <ScriptProblems :compilation="compilation" @line="emit('line', $event)" />
            </template>
        </section>
    </div>
</template>
