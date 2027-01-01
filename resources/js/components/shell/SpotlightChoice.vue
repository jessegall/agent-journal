<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import ChoiceMark from "@components/form/ChoiceMark.vue";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import Icon from "@components/icon/Icon.vue";
import type { Choice } from "./spotlightChoices";

/** One choice of a search filter, with who or what it is before its name and its radio mark at the end. */

// ----------[ Setup ]----------

defineProps<{
    id: string;
    choice: Choice;
    isActive: boolean;
}>();

const emit = defineEmits<{
    choose: [];
    hover: [];
}>();
</script>

<template>
    <BaseButton
        :id="id"
        role="option"
        tabindex="-1"
        :aria-selected="isActive"
        :aria-checked="choice.isChosen"
        class="group/choice flex min-h-7.75 w-full min-w-0 items-center gap-2.25 rounded-control px-2 text-left text-field text-text-2 max-sm:min-h-11"
        :class="{ 'bg-sel text-text': isActive, 'text-text': choice.isChosen }"
        @click="emit('choose')"
        @mousemove="emit('hover')"
    >
        <ActorAvatar v-if="choice.person" :name="choice.person" :mark="choice.mark ?? null" />
        <Icon v-else-if="choice.icon" :name="choice.icon" :size="14" class="flex-none text-text-3" />
        <span class="flex min-w-0 flex-1 items-baseline gap-1.5">
            <span class="truncate" :title="choice.name" :class="{ 'font-medium': choice.isChosen }">
                {{ choice.name }}
            </span>
            <span v-if="choice.note" class="truncate text-text-3" :title="choice.note">{{ choice.note }}</span>
        </span>
        <ChoiceMark :is-chosen="choice.isChosen" />
    </BaseButton>
</template>
