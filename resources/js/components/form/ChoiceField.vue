<script setup lang="ts">
import { computed, ref } from "vue";
import ChipButton from "@components/button/ChipButton.vue";
import Field from "@components/form/Field.vue";
import SearchField from "@components/form/SearchField.vue";
import { translate } from "@shared/translate";

/**
 * A field in which any number of options can be chosen, each a chip that is pressed while it is chosen. While none is,
 * the placeholder says what that means. Many options come with a search and scroll in a box of their own; those with a
 * group stand under its name.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    options: readonly { value: string; label: string; group?: string }[];
    placeholder?: string;
    hint?: string | null;
    error?: string;
}>();

const chosen = defineModel<string[]>({ default: () => [] });

const SEARCHED_OPTIONS = 12;

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const isSearched = computed(() => props.options.length > SEARCHED_OPTIONS);

const shown = computed(() =>
    props.options.filter((option) => option.label.toLowerCase().includes(words.value.trim().toLowerCase())),
);

const groups = computed(() =>
    [...new Set(shown.value.map((option) => option.group))].map((name) => ({
        name,
        options: shown.value.filter((option) => option.group === name),
    })),
);

const isGrouped = computed(() => props.options.some((option) => option.group));

// ----------[ Methods ]----------

function toggle(value: string): void {
    chosen.value = chosen.value.includes(value)
        ? chosen.value.filter((other) => other !== value)
        : [...chosen.value, value];
}
</script>

<template>
    <Field v-slot="{ id, describedBy }" :label="label" :hint="hint" :error="error">
        <div :id="id" role="group" :aria-label="label" :aria-describedby="describedBy" class="flex flex-col gap-2">
            <template v-if="isSearched">
                <SearchField
                    v-model="words"
                    inset
                    :label="translate('core.frontend.form.choice_field.search', { value: label.toLowerCase() })"
                />
            </template>
            <div
                class="flex flex-col gap-3"
                :class="{ 'overflow-y-auto': isSearched, 'max-h-36': isSearched && !isGrouped, 'max-h-64': isGrouped }"
            >
                <template v-for="group in groups" :key="group.name ?? ''">
                    <div class="flex flex-wrap gap-1.5">
                        <template v-if="group.name">
                            <p class="w-full text-small text-text-3" data-choice-group>
                                {{ group.name }}
                                <span class="tabular-nums">{{ group.options.length }}</span>
                            </p>
                        </template>
                        <template v-for="option in group.options" :key="option.value">
                            <ChipButton
                                size="md"
                                class="max-w-full"
                                :pressed="chosen.includes(option.value)"
                                :data-choice="option.value"
                                @click="toggle(option.value)"
                            >
                                <span class="truncate">{{ option.label }}</span>
                            </ChipButton>
                        </template>
                    </div>
                </template>
            </div>
            <template v-if="chosen.length === 0 && placeholder">
                <p class="text-small text-text-3" data-choice-none>{{ placeholder }}</p>
            </template>
        </div>
    </Field>
</template>
