<script setup lang="ts">
import SettingRow from "@components/display/SettingRow.vue";
import Meter from "@components/display/Meter.vue";
defineProps<{ windows?: { title: string; resets: string; value: number }[] }>();
</script>

<template>
    <template v-for="window in windows" :key="window.title">
                <SettingRow :title="window.title" :hint="`Resets ${window.resets}`">
                    <span class="flex items-center gap-2.5">
                        <Meter size="lg" fluid :value="window.value" :label="`${window.value}% used`" />
                        <span
                            class="text-small tabular-nums"
                            :class="window.value >= 90 ? 'font-medium text-text' : 'text-text-3'"
                            >{{ window.value }}% used</span
                        >
                    </span>
                </SettingRow>
            </template>
</template>
