<script setup lang="ts">
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import type { ProfileDetail } from "@shared/CoreTypes";

defineProps<{ profile: ProfileDetail; texts: Record<string, string> }>();
</script>

<template>
    <SettingGroup :label="texts.rules">
        <SettingRow v-if="!profile.rules?.isRead" :title="texts.rules" block>{{ texts.rulesUnavailable }}</SettingRow>
        <template v-else>
            <SettingRow v-for="group in profile.rules.groups" :key="group.label" :title="group.label" block>
                <span v-if="!group.rules.length" class="text-text-3">{{ texts.noRules }}</span>
                <ol v-else class="space-y-1" data-profile-rules>
                    <li v-for="rule in group.rules" :key="rule.number" class="flex gap-2">
                        <span class="text-text-3">{{ rule.number }}</span>{{ rule.text }}
                    </li>
                </ol>
            </SettingRow>
        </template>
        <SettingRow :title="texts.scripts" block>
            <pre v-if="profile.script" class="overflow-x-auto font-mono text-small" data-profile-script>{{ profile.script }}</pre>
            <span v-else class="text-text-3">{{ texts.noScript }}</span>
        </SettingRow>
    </SettingGroup>
</template>
