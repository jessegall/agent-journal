<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import NameBlock from "@components/text/NameBlock.vue";

/**
 * One choice of a group of cards: its icon or a round mark, its title with a line under it that wraps beside the mark,
 * and a tick once it is chosen. It is a
 * radio: OptionCards moves the choice with the arrow keys and names the one card the Tab key stops at.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    line: string;
    isChosen: boolean;
    isTabStop: boolean;
    isDot?: boolean;
}>();

defineSlots<{
    icon?: () => unknown;
}>();

const emit = defineEmits<{
    choose: [];
    confirm: [];
}>();

// ----------[ Methods ]----------

function chooseByKey(event: KeyboardEvent): void {
    if (event.key !== " " && event.key !== "Enter") {
        return;
    }

    event.preventDefault();
    if (event.key === "Enter") {
        emit("confirm");

        return;
    }

    emit("choose");
}
</script>

<template>
    <div
        role="radio"
        :aria-checked="isChosen"
        :tabindex="isTabStop ? 0 : -1"
        class="flex cursor-pointer min-h-13 items-center gap-3 rounded-field px-2 py-2 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        :class="isChosen ? 'bg-sel' : 'hover:bg-hover'"
        @click="emit('choose')"
        @dblclick="emit('confirm')"
        @keydown="chooseByKey"
    >
        <template v-if="isDot">
            <span
                class="size-3.5 flex-none self-start mt-0.75 rounded-full border"
                :class="isChosen ? 'border-4 border-text' : 'border-border-3'"
                aria-hidden="true"
            />
            <span class="min-w-0 flex-1">
                <b class="block text-body font-medium text-text">{{ title }}</b>
                <span class="block text-field text-pretty text-text-3">{{ line }}</span>
            </span>
        </template>
        <template v-else>
            <IconTile class="size-9"><slot name="icon" /></IconTile>
            <NameBlock class="flex-1">
                <template #title>{{ title }}</template>
                <template #subline>{{ line }}</template>
            </NameBlock>
            <template v-if="isChosen"><Icon name="tick" :size="14" class="flex-none" /></template>
        </template>
    </div>
</template>
