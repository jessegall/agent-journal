<script setup lang="ts">
import { nextTick, useTemplateRef } from "vue";
import { radioGroupChoice } from "@/composables/radioGroupKeys";
import { translate } from "@shared/translate";
import type { BookType, BookTypeData } from "@generated/types/books";
import BookTypeCard from "./BookTypeCard.vue";

/**
 * The choice of what a new book starts from, as a row of cards of which one is chosen.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    types: BookTypeData[];
}>();

const chosen = defineModel<BookType>({ required: true });

// ----------[ State ]----------

const group = useTemplateRef<HTMLElement>("group");

// ----------[ Methods ]----------

async function moveBy(event: KeyboardEvent): Promise<void> {
    const values = props.types.map(({ type }) => type);
    const next = radioGroupChoice(event.key, values, chosen.value);

    if (next === null) return;

    event.preventDefault();
    chosen.value = next;
    await nextTick();
    group.value?.querySelectorAll<HTMLElement>('[role="radio"]')[values.indexOf(next)]?.focus();
}
</script>

<template>
    <div
        ref="group"
        role="radiogroup"
        :aria-label="translate('books.frontend.new.start_from')"
        class="grid grid-cols-2 gap-2.5 @min-[680px]:grid-cols-4"
        @keydown="moveBy"
    >
        <template v-for="type in types" :key="type.type">
            <BookTypeCard
                :type="type"
                :is-chosen="type.type === chosen"
                role="radio"
                :aria-checked="type.type === chosen"
                :tabindex="type.type === chosen ? 0 : -1"
                @click="chosen = type.type"
            />
        </template>
    </div>
</template>
