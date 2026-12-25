<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SettingLine from "@components/form/SettingLine.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import { READER_BUTTON } from "@components/reader/readerFacts";
import ReaderPillWords from "@components/reader/ReaderPillWords.vue";
import type { ReaderPillData } from "@/generated/types/core";
import { useHostedActions } from "@shared/usePageActions";

/**
 * Something about a record that has actions of its own, such as the chat it stands in: a button in the row of a small
 * reader, and a line with its value at the end in the column of a wide one. A single action runs at once, more stand in
 * a menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pill: ReaderPillData;
    isLine?: boolean;
}>();

const LINE_VALUE =
    "-mr-1.5 inline-flex h-6 max-w-45 min-w-0 items-center gap-1.5 rounded-control border border-transparent pr-[5px] pl-[7px] text-field text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus aria-expanded:border-border-3 aria-expanded:bg-bg-2";

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const look = computed(() => (props.isLine ? LINE_VALUE : `${READER_BUTTON} max-w-full min-w-0`));

const label = computed(() =>
    props.pill.value ? `${props.pill.title}: ${props.pill.value}` : (props.pill.emptyLabel ?? props.pill.title),
);
</script>

<template>
    <component
        :is="isLine ? SettingLine : 'div'"
        :class="{ 'flex max-w-full min-w-0': !isLine }"
        :label="isLine ? pill.title : undefined"
        :data-reader-pill="pill.title.toLowerCase()"
    >
        <template v-if="pill.actions.length === 1">
            <BaseButton :class="look" :aria-label="label" aria-haspopup="dialog" @click="choose(pill.actions[0])">
                <ReaderPillWords :pill="pill" :is-line="isLine" />
            </BaseButton>
        </template>
        <template v-else>
            <Menu
                class="min-w-0"
                :label="label"
                align="left"
                :keeps-mounted="false"
                :trigger-class="look"
                sheet-on-phone
            >
                <template #trigger><ReaderPillWords :pill="pill" :is-line="isLine" /></template>
                <template v-for="action in pill.actions" :key="action.label">
                    <PageActionMenuItem :action="action" />
                </template>
            </Menu>
        </template>
    </component>
</template>
