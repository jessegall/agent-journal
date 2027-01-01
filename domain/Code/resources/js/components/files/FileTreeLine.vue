<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { withMarkedTurns } from "@shared/turningSigns";
import { fileIconOf, type TreeLine } from "../../fileTree";

/**
 * One folder or file of the tree, further in the deeper it stands. A private file shows by its name and does not open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: Extract<
        TreeLine,
        {
            type: "folder" | "file";
        }
    >;
    isCurrent: boolean;
    isFocusable: boolean;
}>();

const emit = defineEmits<{
    choose: [];
}>();

const STEP = 14;
const FIRST = 8;

// ----------[ Computed ]----------

const isPrivate = computed(() => props.line.type === "file" && props.line.isPrivate);

const icon = computed(() => {
    if (props.line.type === "folder") return "folder";

    return isPrivate.value ? "lock" : fileIconOf(props.line.name);
});
</script>

<template>
    <BaseButton
        role="treeitem"
        :aria-level="line.depth + 1"
        :aria-expanded="line.type === 'folder' ? line.isOpen : undefined"
        :aria-selected="isCurrent"
        :aria-disabled="isPrivate || undefined"
        :tabindex="isFocusable ? 0 : -1"
        class="flex h-6 w-full items-center gap-1.5 rounded-control pr-2 text-left text-field outline-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:h-11"
        :class="[
            isCurrent ? 'bg-sel text-text' : 'hover:bg-hover',
            { 'text-text-3': isPrivate, 'text-text-2': !isPrivate && !isCurrent },
        ]"
        :style="{ paddingLeft: `${FIRST + line.depth * STEP}px` }"
        :data-path="line.path"
        @click="emit('choose')"
    >
        <span
            class="flex w-3 flex-none justify-center text-text-3 transition-transform motion-reduce:transition-none"
            :class="{ 'rotate-90': line.type === 'folder' && line.isOpen }"
        >
            <template v-if="line.type === 'folder'"><Icon name="chevron" :size="10" /></template>
        </span>
        <span class="flex-none text-text-3"><Icon :name="icon" :size="14" /></span>
        <span class="min-w-0 flex-1 truncate">{{ withMarkedTurns(line.name) }}</span>
        <template v-if="isPrivate">
            <span class="flex-none text-small text-text-3">{{ translate("code.frontend.files.private") }}</span>
        </template>
    </BaseButton>
</template>
