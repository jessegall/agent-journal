<script setup lang="ts">
import { computed, ref } from "vue";
import Checkbox from "@components/form/Checkbox.vue";
import SearchField from "@components/form/SearchField.vue";
import type { FindingChoiceData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";

/**
 * The rules or folders findings can be narrowed to, each with how many it has, under a field that searches them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    choices: readonly FindingChoiceData[];
    chosen: readonly string[];
}>();

const emit = defineEmits<{
    toggle: [value: string];
}>();

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const shown = computed(() => {
    const query = words.value.trim().toLowerCase();

    return query === "" ? props.choices : props.choices.filter((choice) => choice.label.toLowerCase().includes(query));
});
</script>

<template>
    <div class="flex max-h-90 flex-col">
        <SearchField v-model="words" autofocus :label="label" />
        <ul class="min-h-0 flex-1 overflow-y-auto p-1.5">
            <template v-for="choice in shown" :key="choice.value">
                <li>
                    <label
                        class="flex min-h-8 cursor-pointer items-center gap-2.5 rounded-control px-2 text-field text-text-2 hover:bg-hover has-checked:bg-sel has-checked:text-text max-sm:min-h-11"
                    >
                        <Checkbox
                            :model-value="chosen.includes(choice.value)"
                            @update:model-value="emit('toggle', choice.value)"
                        />
                        <span class="min-w-0 flex-1 truncate" :title="choice.label">{{ choice.label }}</span>
                        <span class="text-text-3 tabular-nums">{{ numberText(choice.count) }}</span>
                    </label>
                </li>
            </template>
        </ul>
        <template v-if="shown.length === 0">
            <p class="m-0 px-3.5 pb-3.5 text-field text-text-3">
                {{ translate("plugins.frontend.findings.no_match") }}
            </p>
        </template>
    </div>
</template>
