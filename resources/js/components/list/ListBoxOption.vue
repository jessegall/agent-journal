<script setup lang="ts">
import { computed, inject, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { listBoxActiveKey } from "@components/display/listBoxActive";

/**
 * One line of a list box that is taller than a name alone: a small framed mark, what it is, and what stands at its end. The
 * active one has the selection fill; a dashed one makes something new.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        id: string;
        isDashed?: boolean;
    }>(),
    {
        isDashed: false,
    },
);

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
        :aria-selected="isActive"
        class="flex w-full items-center gap-2.5 rounded-field text-left outline-none hover:bg-hover"
        :class="[
            isDashed ? 'min-h-10 max-[760px]:min-h-11' : 'min-h-12 max-[760px]:min-h-14',
            { 'bg-sel hover:bg-sel': isActive },
        ]"
        @click="emit('choose')"
    >
        <span
            aria-hidden="true"
            class="ml-2 grid size-6 shrink-0 place-items-center rounded-control border border-border-2 text-text-3"
            :class="{ 'border-dashed': isDashed }"
        >
            <slot name="mark" />
        </span>
        <span class="my-1.5 min-w-0 flex-1"><slot /></span>
        <span class="mr-2.5 flex shrink-0 items-center gap-2.5 empty:hidden"><slot name="end" /></span>
    </BaseButton>
</template>
