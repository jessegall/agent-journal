<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import NameBlock from "@components/text/NameBlock.vue";

/**
 * One choice of a group of cards: its icon, its title with a line under it, and a tick once it is chosen. It is a
 * radio: OptionCards moves the choice with the arrow keys and names the one card the Tab key stops at.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    line: string;
    isChosen: boolean;
    isTabStop: boolean;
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
        class="flex cursor-pointer items-center gap-3 rounded-field border px-3 py-2.5 hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
        :class="isChosen ? 'border-brand shadow-[inset_0_0_0_1px_var(--brand)]' : 'border-border-2'"
        @click="emit('choose')"
        @dblclick="emit('confirm')"
        @keydown="chooseByKey"
    >
        <IconTile class="size-8"><slot name="icon" /></IconTile>
        <NameBlock class="flex-1">
            <template #title>{{ title }}</template>
            <template #subline>{{ line }}</template>
        </NameBlock>
        <template v-if="isChosen"><Icon name="tick" :size="14" class="flex-none" /></template>
    </div>
</template>
