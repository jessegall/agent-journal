<script setup lang="ts">
import { nextTick, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { bookChapterLimits } from "@generated/types/books";

/**
 * The chapters a new book starts with, each named in place, with a way to leave one out and to add one.
 */

// ----------[ Setup ]----------

const chapters = defineModel<string[]>({ required: true });

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");

// ----------[ Methods ]----------

function rename(position: number, title: string): void {
    chapters.value = chapters.value.map((other, index) => (index === position ? title : other));
}

function remove(position: number): void {
    chapters.value = chapters.value.filter((_, index) => index !== position);
}

async function add(): Promise<void> {
    chapters.value = [...chapters.value, ""];
    await nextTick();
    [...(list.value?.querySelectorAll("input") ?? [])].at(-1)?.focus();
}
</script>

<template>
    <div>
        <ol ref="list" class="m-0 list-none border-t border-line p-0" :class="{ hidden: chapters.length === 0 }">
            <template v-for="(chapter, index) in chapters" :key="index">
                <li class="flex h-9.5 items-center border-b border-line" data-new-chapter>
                    <span class="w-7 flex-none text-field text-text-3 tabular-nums">{{ index + 1 }}</span>
                    <Input
                        :model-value="chapter"
                        bare
                        :aria-label="translate('books.frontend.new.chapter', { number: index + 1 })"
                        class="min-w-0 flex-1 text-body"
                        :maxlength="bookChapterLimits.title"
                        @update:model-value="rename(index, $event)"
                        @keydown.enter.prevent="add"
                    />
                    <IconButton
                        icon="close"
                        :label="translate('books.frontend.new.remove_chapter', { title: chapter })"
                        :disabled="chapters.length === 1"
                        class="mr-0.5"
                        @click="remove(index)"
                    />
                </li>
            </template>
        </ol>
        <BaseButton
            class="mt-1.5 -ml-1.5 flex h-8 items-center gap-2 rounded-control px-1.5 text-body text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
            data-add-chapter
            @click="add"
        >
            <Icon name="plus" :size="14" />
            {{ translate("books.frontend.new.add_chapter") }}
        </BaseButton>
    </div>
</template>
