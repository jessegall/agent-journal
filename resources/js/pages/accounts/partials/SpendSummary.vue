<script setup lang="ts">
import SettingRow from "@components/display/SettingRow.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
defineProps<{ left?: string; periods?: { value: string; label: string }[]; sentence?: string }>();
const period = defineModel<string>("period", { default: "" });
</script>

<template>
    <SettingRow title="Left to spend">
                <strong class="font-medium text-text tabular-nums">{{ left }}</strong>
            </SettingRow>
            <SettingRow title="Spent" :hint="sentence">
                <SegmentedControl v-model="period" label="Period" :items="periods ?? []" />
            </SettingRow>
</template>
