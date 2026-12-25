<script setup lang="ts">
import { computed, inject, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { listBoxActiveKey } from "@components/display/listBoxActive";
import ChoiceMark from "@components/form/ChoiceMark.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import type { TagChoiceData } from "@generated/types/tags";
import { translate } from "@shared/translate";

/**
 * A tag in the list to choose from: a tick when the record has it, or a dot for the one that is chosen, its name with the
 * typed words marked, that it is close to a new name, and how many records it has.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    tag: TagChoiceData;
    words: string;
    isTicked: boolean;
    isClose: boolean;
    isSingle?: boolean;
}>();

const emit = defineEmits<{
    choose: [];
}>();

// ----------[ Composables ]----------

const activeId = inject(listBoxActiveKey, ref(null));

// ----------[ Computed ]----------

const isActive = computed(() => activeId.value === props.id);
</script>

<template>
    <BaseButton
        :id="id"
        role="option"
        tabindex="-1"
        :aria-selected="isTicked"
        class="group/choice flex min-h-8.5 w-full items-center gap-2 rounded-field px-2 text-left text-field hover:bg-hover pointer-coarse:min-h-11"
        :class="{ 'bg-sel hover:bg-sel': isActive }"
        data-tag-choice
        @click="emit('choose')"
    >
        <ChoiceMark :is-chosen="isTicked" :takes-several="!isSingle" />
        <span class="min-w-0 truncate"><HighlightedText :text="tag.name" :words="words" /></span>
        <template v-if="isClose">
            <span class="min-w-0 truncate text-text-3">
                {{ translate("tags.frontend.picker.close_to", { words }) }}
            </span>
        </template>
        <span class="ml-auto pl-2 text-small text-text-3 tabular-nums">{{ tag.count }}</span>
    </BaseButton>
</template>
