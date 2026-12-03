<script setup lang="ts">
import SettingRow from "@components/display/SettingRow.vue";
import type { ProfileDetail } from "@shared/CoreTypes";

/**
 * The rules a profile's agents work under, by group; a profile whose rules could not be read says so.
 */
defineProps<{ rules: ProfileDetail["rules"] }>();
</script>

<template>
    <template v-if="rules === null || !rules.isRead">
        <SettingRow title="Rules it works under" block>Rules not available</SettingRow>
    </template>
    <template v-else>
        <template v-for="group in rules.groups" :key="group.label">
            <SettingRow :title="group.label" block>
                <template v-if="group.rules.length === 0">
                    <span class="text-text-3">No rules</span>
                </template>
                <template v-else>
                    <ol class="space-y-1" data-profile-rules>
                        <template v-for="rule in group.rules" :key="rule.number">
                            <li class="flex gap-2">
                                <span class="text-text-3">{{ rule.number }}</span
                                >{{ rule.text }}
                            </li>
                        </template>
                    </ol>
                </template>
            </SettingRow>
        </template>
    </template>
</template>
