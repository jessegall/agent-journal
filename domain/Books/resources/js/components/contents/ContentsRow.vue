<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ContentsLine } from "../../contentsMoves";
import ContentsLineMenu from "./ContentsLineMenu.vue";
import ContentsName from "./ContentsName.vue";

/**
 * One line of the contents that are changed: a grip to drag it by, its name, and what can be done with it. The line it is
 * dragged under shows where it would stand.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: ContentsLine;
    isRenamed: boolean;
    isDropPlace: boolean;
    dragOffset: number | null;
    canMoveUp: boolean;
    canMoveDown: boolean;
}>();

const emit = defineEmits<{
    grab: [event: PointerEvent];
    startRename: [];
    rename: [title: string];
    cancelRename: [];
    move: [step: -1 | 1];
    addPage: [];
    remove: [];
}>();

const GRIP_KEYS = ["Alt+ArrowUp", "Alt+ArrowDown"].join(" ");

// ----------[ Computed ]----------

const title = computed(() => props.line.part.title);
const isDragged = computed(() => props.dragOffset !== null);

// ----------[ Methods ]----------

function pressKey(event: KeyboardEvent): void {
    if (!event.altKey || (event.key !== "ArrowUp" && event.key !== "ArrowDown")) return;

    event.preventDefault();
    emit("move", event.key === "ArrowUp" ? -1 : 1);
}
</script>

<template>
    <li
        class="relative flex items-center gap-1.5 rounded-control text-body"
        :class="[
            line.isChapter
                ? 'mt-2 h-9.5 font-medium text-text first:mt-0 max-[760px]:mt-2.5 max-[760px]:h-15'
                : 'h-8.75 pl-5 text-text-2 max-[760px]:h-12 max-[760px]:pl-2.5',
            {
                'z-10 -rotate-1 border border-border-3 bg-raised shadow-(--shadow-window)': isDragged,
                'max-[760px]:text-[16px]': true,
            },
        ]"
        :style="isDragged ? { transform: `translateY(${dragOffset}px)` } : undefined"
        :data-contents-line="line.part.id"
        @keydown="pressKey"
    >
        <BaseButton
            class="grid h-7 w-5 flex-none cursor-grab touch-none place-items-center rounded-control text-text-4 hover:text-text-2 focus-visible:outline-2 focus-visible:outline-focus max-[760px]:h-11 max-[760px]:w-11"
            :aria-label="translate('books.frontend.contents.drag', { title })"
            :aria-keyshortcuts="GRIP_KEYS"
            data-contents-grip
            @pointerdown="emit('grab', $event)"
        >
            <Icon name="grip" :size="13" />
        </BaseButton>
        <template v-if="isRenamed">
            <ContentsName
                :label="translate('books.frontend.contents.rename')"
                :value="title"
                @keep="emit('rename', $event)"
                @cancel="emit('cancelRename')"
            />
        </template>
        <template v-else>
            <span class="min-w-0 flex-1 truncate" @dblclick="emit('startRename')">{{ title }}</span>
        </template>
        <ContentsLineMenu
            :title="title"
            :can-move-up="canMoveUp"
            :can-move-down="canMoveDown"
            @rename="emit('startRename')"
            @move="emit('move', $event)"
            @add-page="emit('addPage')"
            @remove="emit('remove')"
        />
        <template v-if="isDropPlace">
            <span
                class="pointer-events-none absolute inset-x-0 -bottom-px h-0.5 rounded-full bg-text"
                data-drop-place
            />
        </template>
    </li>
</template>
