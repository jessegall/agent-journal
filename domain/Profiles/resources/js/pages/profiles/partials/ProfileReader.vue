<script setup lang="ts">
import Reader from "@components/reader/Reader.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import type { ProfilePageTargetData, ProfileSkillList as ProfileSkillsData } from "@shared/CoreTypes";
import type { ProfileSettingsEditorData } from "@generated/types/core";
import ProfileSettingsEditor from "./ProfileSettingsEditor.vue";
import ProfileSkills from "./ProfileSkills.vue";
import ProfileRules from "./ProfileRules.vue";

defineOptions({ inheritAttrs: false });
defineProps<{
    target: ProfilePageTargetData;
    skills?: ProfileSkillsData;
    editor?: ProfileSettingsEditorData;
    texts: Record<string, string>;
}>();
</script>

<template>
    <template v-if="editor">
        <ProfileSettingsEditor :key="target.key" :editor="editor" :profile="target" :skills="skills" :texts="texts">
            <ProfileRules :profile="target" :texts="texts" />
        </ProfileSettingsEditor>
    </template>
    <template v-else>
        <Reader compact :title="target.label" :abstract="target.description" data-profile-reader>
            <template v-if="target.isRetired">
                <p class="text-text-2" data-profile-retired>{{ texts.retired }}</p>
            </template>
            <template v-else>
                <SettingGroup :label="texts.profile">
                    <SettingItem :title="texts.key" :hint="texts.keyHint"
                        ><code data-profile-key>{{ target.key }}</code></SettingItem
                    >
                    <SettingItem :title="texts.type" :hint="texts.typeHint">{{ target.type }}</SettingItem>
                    <SettingItem :title="texts.work" :hint="target.tierDescription ?? texts.workHint">{{
                        target.tier
                    }}</SettingItem>
                    <template v-if="target.preferredDriver">
                        <SettingItem :title="texts.preferredDriver" :hint="texts.driverHint">
                            {{ target.preferredDriver }}
                        </SettingItem>
                    </template>
                </SettingGroup>
                <template v-if="skills">
                    <ProfileSkills :profile-key="target.key" :profile-label="target.label" :skills="skills" />
                </template>
                <ProfileRules :profile="target" :texts="texts" />
            </template>
        </Reader>
    </template>
</template>
