<script setup lang="ts">
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { useSettingSwitch } from "@/composables/useSettingSwitch";
import type { AgentSwitchesData } from "@generated/types/agents";

/**
 * The switch for starting agents, with the settings below it that fold away while it is off, and those apart from it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    switches: AgentSwitchesData;
    label?: string;
}>();

// ----------[ Composables ]----------

const { isOn } = useSettingSwitch(() => props.switches.starting);
</script>

<template>
    <div class="flex flex-col border-b border-line px-1 py-1" data-agent-switches>
        <template v-if="label">
            <p class="px-2 pt-1.5 pb-0.5 text-small text-text-3">{{ label }}</p>
        </template>
        <ReaderSettingSelect :setting="switches.starting" />
        <FoldRegion :is-open="isOn">
            <template v-for="setting in switches.whileStarting" :key="setting.title">
                <ReaderSettingSelect :setting="setting" />
            </template>
        </FoldRegion>
        <template v-for="setting in switches.apart" :key="setting.title">
            <ReaderSettingSelect :setting="setting" />
        </template>
    </div>
</template>
