<script setup lang="ts">
import Icon, { type ShownIconName } from "@components/icon/Icon.vue";
import SiteIcon from "@components/icon/SiteIcon.vue";
import RecordBack from "@components/reader/RecordBack.vue";
import RecordClose from "@components/reader/RecordClose.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { IconStatus, MenuData, MenuReferenceData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * A record's header on one line, as high as the header of the list beside it: its icon showing its state, its kind and
 * number, which make way for its title cut short once the title on the page is out of sight, its menu directly after
 * it, then its actions and Close. Without a title on the page both stand here. The `close` slot takes the
 * place of Close, for a page that is left another way, and the `menu` slot that of the menu of its record.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    meta?: string;
    icon?: ShownIconName;
    iconStatus?: IconStatus | null;
    image?: string | null;
    contextMenu?: MenuReferenceData | null;
    menu?: MenuData | null;
    titleOnPage?: "none" | "seen" | "passed";
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
const navigation = useRecordNavigation();
</script>

<template>
    <header
        class="flex h-11 flex-none items-center gap-2 border-b border-line bg-bg pr-2"
        :class="navigation.isInPanel ? 'pl-4' : 'pl-6 @max-2xl:pl-2'"
        data-record-header
    >
        <RecordBack />
        <template v-if="image">
            <SiteIcon :address="image" />
        </template>
        <template v-else-if="icon">
            <span class="grid flex-none text-text-3 [--icon-cut:var(--bg)]">
                <Icon :name="icon" :size="16" :state="iconStatus" />
            </span>
        </template>
        <template v-if="meta && titleOnPage !== 'none' && titleOnPage">
            <Transition
                mode="out-in"
                enter-active-class="transition duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                enter-from-class="translate-y-1.5 opacity-0"
            >
                <span
                    v-if="titleOnPage === 'seen'"
                    class="flex-none text-field whitespace-nowrap text-text-3"
                    data-record-meta
                >
                    {{ meta }}
                </span>
                <span
                    v-else
                    class="min-w-0 truncate text-empty font-semibold text-text"
                    aria-hidden="true"
                    data-record-passed-title
                >
                    {{ shown(title) }}
                </span>
            </Transition>
        </template>
        <template v-else>
            <template v-if="meta">
                <span class="flex-none text-field whitespace-nowrap text-text-3 @max-2xl:hidden">{{ meta }}</span>
            </template>
            <component
                :is="titleOnPage === 'none' ? 'h2' : 'span'"
                class="min-w-0 truncate text-empty font-semibold text-text"
            >
                {{ shown(title) }}
            </component>
        </template>
        <slot name="menu">
            <template v-if="contextMenu">
                <ItemMenuButton :mark="contextMenu.mark" :subject="title" :menu="menu" />
            </template>
        </slot>
        <span class="flex-1" />
        <div class="flex flex-none items-center gap-1" data-reader-actions><slot /></div>
        <slot name="close"><RecordClose /></slot>
    </header>
</template>
