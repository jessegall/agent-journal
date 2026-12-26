<script setup lang="ts">
import { computed, ref } from "vue";
import TitledSection from "@components/display/TitledSection.vue";
import PanelListItem from "@components/list/PanelListItem.vue";
import StartedAgentMore from "./StartedAgentMore.vue";
import { translate } from "@shared/translate";
import type { PanelItemData } from "@generated/types/core";

/**
 * The tasks of a child, the one it works on first; those that are finished stand folded behind their number.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    records: PanelItemData[];
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const openRecords = computed(() => props.records.filter((record) => record.group?.isFolded !== true));
const finishedCount = computed(() => props.records.length - openRecords.value.length);
const shownRecords = computed(() => (isOpen.value ? props.records : openRecords.value));
</script>

<template>
    <TitledSection
        :title="translate('chat.frontend.display.started_agent_overview.tasks')"
        :level="3"
        compact
        is-inset
        data-started-agent-records
    >
        <template #aside>
            <span class="text-small text-text-3 tabular-nums">
                {{
                    translate("chat.frontend.display.started_agent_overview.finished_of", {
                        finished: finishedCount,
                        total: records.length,
                    })
                }}
            </span>
        </template>
        <div>
            <template v-for="record in shownRecords" :key="record.key">
                <PanelListItem :item="record" size="compact" :parts="[]" />
            </template>
        </div>
        <template v-if="finishedCount > 0">
            <StartedAgentMore
                v-model="isOpen"
                class="mx-6"
                :label="
                    translate('chat.frontend.display.started_agent_overview.show_finished', { number: finishedCount })
                "
            />
        </template>
    </TitledSection>
</template>
