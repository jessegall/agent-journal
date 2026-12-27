<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SettingLine from "@components/form/SettingLine.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import { MENU_BUTTON_LOOKS } from "@components/menu/menuButtonLooks";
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

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const look = computed(() => (props.isLine ? "value" : "fitted"));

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
            <BaseButton
                :class="MENU_BUTTON_LOOKS[look]"
                :aria-label="label"
                aria-haspopup="dialog"
                @click="choose(pill.actions[0])"
            >
                <ReaderPillWords :pill="pill" :is-line="isLine" />
            </BaseButton>
        </template>
        <template v-else>
            <Menu class="min-w-0" :label="label" align="left" :keeps-mounted="false" :look="look" sheet-on-phone>
                <template #trigger><ReaderPillWords :pill="pill" :is-line="isLine" /></template>
                <template v-for="action in pill.actions" :key="action.label">
                    <PageActionMenuItem :action="action" />
                </template>
            </Menu>
        </template>
    </component>
</template>
