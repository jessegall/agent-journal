<script setup lang="ts">
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import type { ProfilePageTargetData } from "@generated/types/profiles";

defineProps<{ profile: ProfilePageTargetData; texts: Record<string, string> }>();
</script>

<template>
    <SettingGroup :label="texts.rules">
        <template v-if="!profile.rules?.isRead">
            <SettingItem :title="texts.rules" block>{{ texts.rulesUnavailable }}</SettingItem>
        </template>
        <template v-else>
            <template v-for="group in profile.rules.groups" :key="group.label">
                <SettingItem :title="group.label" block>
                    <template v-if="!group.rules.length">
                        <span class="text-text-3">{{ texts.noRules }}</span>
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
                </SettingItem>
            </template>
        </template>
        <SettingItem :title="texts.scripts" block>
            <template v-if="profile.script">
                <pre class="overflow-x-auto font-mono text-small" data-profile-script>{{ profile.script }}</pre>
            </template>
            <template v-else>
                <span class="text-text-3">{{ texts.noScript }}</span>
            </template>
        </SettingItem>
    </SettingGroup>
</template>
