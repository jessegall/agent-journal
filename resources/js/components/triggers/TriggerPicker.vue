<script setup lang="ts">
import { computed, onMounted, ref, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { TriggerFormData } from "@generated/types/core";

/**
 * Chooses a trigger: a search field over every choice by group. Typing also finds what a choice can be about, such as a
 * tool, which is then filled in already.
 */

// ----------[ Types ]----------

export type PickedTrigger = { form: TriggerFormData; filled: Record<string, string> };
type Offer = PickedTrigger & { label: string; heading: string };

// ----------[ Setup ]----------

const props = defineProps<{
    forms: TriggerFormData[];
}>();

const emit = defineEmits<{
    pick: [picked: PickedTrigger];
    close: [];
}>();

// ----------[ State ]----------

const words = ref("");
const marked = ref(0);
const search = useTemplateRef<InstanceType<typeof Input>>("search");

// ----------[ Computed ]----------

const offers = computed<Offer[]>(() => {
    const query = words.value.trim().toLowerCase();

    if (query === "") return props.forms.map((form) => ({ form, filled: {}, label: form.label, heading: form.group }));

    return props.forms.flatMap((form) => matchesOf(form, query));
});

// ----------[ Watchers ]----------

watch(words, () => (marked.value = 0));

// ----------[ Lifecycle ]----------

onMounted(() => search.value?.focus());

// ----------[ Methods ]----------

function matchesOf(form: TriggerFormData, query: string): Offer[] {
    const itself = form.label.toLowerCase().includes(query)
        ? [{ form, filled: {}, label: form.label, heading: form.group }]
        : [];
    const about = form.inputs
        .filter((input) => input.type === "choice" && !input.isList && !input.dependsOn)
        .flatMap((input) =>
            input.choices
                .filter((choice) => choice.label.toLowerCase().includes(query))
                .map((choice) => ({
                    form,
                    filled: { [input.name]: choice.values[0] },
                    label: choice.label,
                    heading: form.label,
                })),
        );

    return [...itself, ...about];
}

function press(event: KeyboardEvent): void {
    const count = offers.value.length;

    if (event.key === "Escape") {
        event.stopPropagation();

        if (words.value === "") emit("close");
        else words.value = "";
    }

    if (count === 0) return;

    if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        event.preventDefault();
        marked.value = (marked.value + (event.key === "ArrowDown" ? 1 : count - 1)) % count;
    }

    if (event.key === "Enter") {
        event.preventDefault();
        emit("pick", offers.value[marked.value]);
    }
}

function headsGroup(position: number): boolean {
    return position === 0 || offers.value[position - 1].heading !== offers.value[position].heading;
}
</script>

<template>
    <div data-trigger-picker @keydown="press">
        <div class="flex items-center gap-2.25 px-2.75 py-1">
            <Icon name="search" class="flex-none text-text-3" />
            <Input
                ref="search"
                v-model="words"
                bare
                :placeholder="translate('core.frontend.triggers.search')"
                :aria-label="translate('core.frontend.triggers.search')"
                class="min-w-0 flex-1 text-small max-sm:text-[16px]"
                data-trigger-search
            />
            <IconButton
                icon="close"
                size="sm"
                :label="translate('core.frontend.triggers.close')"
                @click="emit('close')"
            />
        </div>
        <div class="max-h-168 overflow-y-auto border-t border-border px-1 pb-1.25">
            <template v-for="(offer, position) in offers" :key="`${offer.form.key}-${offer.label}`">
                <div v-if="headsGroup(position)" class="px-1.75 pt-2 pb-1 pl-7.5 text-small text-text-3">
                    {{ offer.heading }}
                </div>
                <button
                    type="button"
                    class="flex w-full items-center gap-2.25 rounded-control px-1.75 py-1.5 text-left text-field max-sm:min-h-11"
                    :class="{ 'bg-hover': position === marked }"
                    data-trigger-offer
                    @mouseenter="marked = position"
                    @click="emit('pick', offer)"
                >
                    <Icon :name="offer.form.icon" class="flex-none text-text-3" />
                    <span class="min-w-0 flex-1 truncate">{{ offer.label }}</span>
                </button>
            </template>
            <div v-if="offers.length === 0" class="px-1.75 py-2 text-small text-text-3">
                {{ translate("core.frontend.triggers.no_match") }}
            </div>
        </div>
    </div>
</template>
