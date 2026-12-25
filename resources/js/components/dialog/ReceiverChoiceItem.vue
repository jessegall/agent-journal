<script setup lang="ts">
import ChoiceMark from "@components/form/ChoiceMark.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import type { ReceiverChoiceData } from "@/generated/types/core";

/**
 * One agent, user or project to choose in a dialog: its mark, its name and what stands beside it.
 */

// ----------[ Setup ]----------

defineProps<{
    choice: ReceiverChoiceData;
    isChosen: boolean;
    takesSeveral: boolean;
}>();

defineEmits<{
    choose: [];
}>();
</script>

<template>
    <label
        class="group/choice relative flex h-8.5 items-center gap-2.5 rounded-control px-2 text-field hover:bg-hover has-focus-visible:outline-2 has-focus-visible:-outline-offset-2 has-focus-visible:outline-focus pointer-coarse:h-11.5"
        :data-receiver="choice.value"
    >
        <input
            class="absolute size-px opacity-0"
            name="receiver"
            :type="takesSeveral ? 'checkbox' : 'radio'"
            :value="choice.value"
            :checked="isChosen"
            @change="$emit('choose')"
        />
        <ChoiceMark :is-chosen="isChosen" :takes-several="takesSeveral" />
        <template v-if="choice.mark"><DriverIcon class="flex-none" :mark="choice.mark" :size="14" /></template>
        <template v-else-if="choice.icon"><Icon class="flex-none" :name="choice.icon" :size="14" /></template>
        <span class="min-w-0 truncate">{{ choice.label }}</span>
        <template v-if="choice.detail">
            <span class="max-w-1/2 flex-none truncate text-text-3">{{ choice.detail }}</span>
        </template>
    </label>
</template>
