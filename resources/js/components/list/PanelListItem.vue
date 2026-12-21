<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import type { PanelItemData } from "@/generated/types/core";

/**
 * An item of a list in a panel, with a line under it from edge to edge: large with its second line while something goes
 * on with it, small without one, and quiet once it has ended. The dots of its menu take the place of the note at its end
 * under the pointer, and stand beside it where there is no pointer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: PanelItemData;
    selected?: boolean;
}>();

// ----------[ Computed ]----------

const isLarge = computed(() => props.item.line !== null);
const hasEnded = computed(() => props.item.group?.isFolded === true);

const noteWhileMenuShows = computed(() =>
    props.item.contextMenu
        ? "group-focus-within/item:opacity-0 group-hover/item:opacity-0 group-has-aria-expanded/item:opacity-0 pointer-coarse:mr-8 pointer-coarse:opacity-100!"
        : undefined,
);
</script>

<template>
    <div class="group/item relative scroll-my-8" :data-panel-item="item.key">
        <component
            :is="item.href ? Link : 'div'"
            :href="item.href ?? undefined"
            class="group/link block outline-none"
            preserve-scroll
            preserve-state
            :data-context-menu="item.contextMenu?.mark"
        >
            <ListItem variant="panel" :opens="Boolean(item.href)" static :selected="selected" :dim="hasEnded">
                <template v-if="item.icon" #lead>
                    <span class="grid w-8 flex-none place-items-center">
                        <ListItemIcon
                            :state="item.iconStatus"
                            :state-label="item.iconStatusLabel ?? undefined"
                            :size="isLarge ? undefined : 'sm'"
                        >
                            <Transition
                                enter-active-class="transition-[opacity,scale,rotate] duration-240 ease-out motion-reduce:transition-none"
                                enter-from-class="scale-40 -rotate-90 opacity-0"
                                leave-active-class="hidden"
                            >
                                <Icon
                                    :key="item.iconStatus ?? 'none'"
                                    :name="item.icon"
                                    :size="isLarge ? 16 : 13"
                                    :state="item.iconStatus"
                                />
                            </Transition>
                        </ListItemIcon>
                    </span>
                </template>
                <template #title>
                    <span :class="{ 'font-medium': isLarge }">{{ item.label }}</span>
                    <template v-if="item.iconStatusLabel">
                        <span class="sr-only">{{ item.iconStatusLabel }}</span>
                    </template>
                </template>
                <template v-if="item.line" #subline>{{ item.line }}</template>
                <template v-if="item.note" #trail>
                    <span
                        class="min-w-7 flex-none text-right text-small text-text-4 tabular-nums"
                        :class="noteWhileMenuShows"
                        data-panel-item-note
                    >
                        {{ item.note }}
                    </span>
                </template>
            </ListItem>
        </component>
        <template v-if="item.contextMenu">
            <span
                class="absolute top-1/2 right-3 -translate-y-1/2 opacity-0 group-focus-within/item:opacity-100 group-hover/item:opacity-100 has-aria-expanded:opacity-100 pointer-coarse:opacity-100"
            >
                <ItemMenuButton :mark="item.contextMenu.mark" :subject="item.label" />
            </span>
        </template>
    </div>
</template>
