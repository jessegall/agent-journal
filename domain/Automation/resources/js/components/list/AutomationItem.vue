<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import type { AutomationListItemData } from "@generated/types/automation";
import { shortMoment } from "@shared/format";
import { useNow } from "@shared/useNow";

/**
 * An automation in the list: its name, what it waits for and what it does then, and at the end how it stands or its next
 * time.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: AutomationListItemData;
    selected: boolean;
}>();

const TONES: Partial<Record<NonNullable<AutomationListItemData["iconStatus"]>, string>> = {
    waiting: "text-tone-warn",
    failed: "text-danger-text",
};

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const moment = computed(() => (props.item.at === null ? null : shortMoment(props.item.at, now.value)));
const tone = computed(() => (props.item.iconStatus ? TONES[props.item.iconStatus] : undefined));
</script>

<template>
    <ListPageItem :item="item" :selected="selected" :dim="item.isPaused">
        <template #lead>
            <ListItemIcon
                :name="item.icon"
                :state="item.iconStatus"
                :state-label="item.iconStatusLabel ?? undefined"
                :class="{ 'text-text-3!': item.isPaused }"
            />
        </template>
        <template #subline>
            {{ item.when }}
            <template v-if="item.when && item.what">
                <Icon name="arrow" :size="12" class="mx-0.5 inline-block align-[-2px] text-text-4" />
            </template>
            {{ item.what }}
        </template>
        <template #trail>
            <template v-if="item.iconStatusLabel || item.at">
                <span
                    class="flex-none text-meta whitespace-nowrap tabular-nums"
                    :class="tone ?? 'text-text-3'"
                    data-automation-standing
                >
                    {{ item.iconStatusLabel }}
                    <template v-if="item.at">
                        <time :datetime="item.at">{{ moment }}</time>
                    </template>
                </span>
            </template>
        </template>
    </ListPageItem>
</template>
