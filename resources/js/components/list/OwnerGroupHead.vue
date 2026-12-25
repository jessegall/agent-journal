<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import WaitingCount from "@components/list/WaitingCount.vue";
import type { ListGroupData } from "@/generated/types/core";
import { foldingGroups, provideMenuCapability } from "@shared/menuActions";
import { useMenuTarget } from "@shared/useContextMenu";

/**
 * The head of the records of one chat on a list page: the mark of its agent, the name of the chat, the agent beside it
 * and how many records it holds. It is a band from edge to edge, or a quiet line in the columns of the items while it
 * stands inside a section. It folds, and its menu stands beside the count under the pointer.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        group: ListGroupData;
        isInSection?: boolean;
        waitingCount?: number;
    }>(),
    {
        waitingCount: 0,
    },
);

const emit = defineEmits<{
    foldAll: [isOpen: boolean];
}>();

const isOpen = defineModel<boolean>("open", { default: true });

// ----------[ Composables ]----------

const menuTarget = useMenuTarget(() => ({
    key: "list-group",
    subject: props.group.key,
    menu: props.group.menu,
    capabilities: [provideMenuCapability(foldingGroups, { setAll: (isEveryOpen) => emit("foldAll", isEveryOpen) })],
}));

// ----------[ Computed ]----------

const nameTone = computed(() => (props.group.isGone ? "text-text-2" : "text-text"));
</script>

<template>
    <div
        class="group/item relative flex w-full items-center text-body before:absolute before:inset-x-2 before:rounded-control hover:before:bg-hover has-[[data-group-fold]:focus-visible]:before:outline-2 has-[[data-group-fold]:focus-visible]:before:-outline-offset-2 has-[[data-group-fold]:focus-visible]:before:outline-focus"
        :class="
            isInSection
                ? 'h-8.5 pr-4 pl-4 before:inset-y-px pointer-coarse:h-11.5'
                : 'h-9.25 border-b border-line bg-bg-2 px-4 shadow-[0_-1px_0_var(--line)] before:inset-y-[3px] pointer-coarse:h-12.5'
        "
        :data-context-menu="menuTarget.mark"
        :data-owner-group="group.key"
    >
        <span
            class="relative flex flex-none justify-center"
            :class="[
                isInSection ? 'mr-2.5 w-8' : 'mr-2 w-4',
                group.mark ? nameTone : 'text-text-2',
                { 'opacity-55 grayscale': group.isGone },
            ]"
        >
            <template v-if="group.mark">
                <DriverIcon :mark="group.mark" :size="14" />
            </template>
            <template v-else>
                <Icon :name="group.icon" :size="16" />
            </template>
        </span>
        <BaseButton
            class="flex min-w-0 flex-1 items-baseline gap-2 text-left outline-none after:absolute after:inset-0"
            :aria-expanded="isOpen"
            data-group-fold
            @click="isOpen = !isOpen"
        >
            <span class="relative min-w-0 truncate font-medium" :class="nameTone">{{ group.label }}</span>
            <template v-if="group.detail">
                <span class="relative max-w-1/2 flex-none truncate text-text-3" data-group-detail>
                    {{ group.detail }}
                </span>
            </template>
        </BaseButton>
        <span
            class="relative z-1 mr-1 opacity-0 group-focus-within/item:opacity-100 group-hover/item:opacity-100 has-aria-expanded:opacity-100 pointer-coarse:hidden"
        >
            <ItemMenuButton :mark="menuTarget.mark" :subject="group.label" :menu="group.menu" />
        </span>
        <template v-if="!isOpen && waitingCount > 0">
            <WaitingCount class="relative mr-3" :count="waitingCount" />
        </template>
        <span class="relative text-small text-text-3 tabular-nums" data-group-count>{{ group.total }}</span>
        <span
            class="relative ml-2 text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
            :class="{ 'rotate-90': isOpen }"
        >
            <Icon name="chevron" :size="12" />
        </span>
    </div>
</template>
