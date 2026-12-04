<script setup lang="ts">
import Reader from "@components/reader/Reader.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import type { ProfileDetail, ProfileSkills as ProfileSkillsData } from "@shared/CoreTypes";
import type { ProfileSettingsEditorData } from "@generated/types/core";
import ProfileSettingsEditor from "./ProfileSettingsEditor.vue";
import ProfileSkills from "./ProfileSkills.vue";
import ProfileRules from "./ProfileRules.vue";

defineProps<{ profile: ProfileDetail; skills?: ProfileSkillsData; editor?: ProfileSettingsEditorData; texts: Record<string, string> }>();
</script>

<template>
    <ProfileSettingsEditor v-if="editor" :editor="editor" :profile="profile" :skills="skills" :texts="texts">
        <ProfileRules :profile="profile" :texts="texts" />
    </ProfileSettingsEditor>
    <Reader v-else compact :title="profile.label" :abstract="profile.description" data-profile-reader>
        <p v-if="profile.isRetired" class="text-text-2" data-profile-retired>{{ texts.retired }}</p>
        <template v-else>
            <SettingGroup :label="texts.profile">
                <SettingRow :title="texts.key" :hint="texts.keyHint"><code data-profile-key>{{ profile.key }}</code></SettingRow>
                <SettingRow :title="texts.type" :hint="texts.typeHint">{{ profile.type }}</SettingRow>
                <SettingRow :title="texts.work" :hint="profile.tierDescription ?? texts.workHint">{{ profile.tier }}</SettingRow>
                <SettingRow v-if="profile.preferredDriver" :title="texts.preferredDriver" :hint="texts.driverHint">
                    {{ profile.preferredDriver }}
                </SettingRow>
            </SettingGroup>
            <ProfileSkills v-if="skills" :profile-key="profile.key" :profile-label="profile.label" :skills="skills" />
            <ProfileRules :profile="profile" :texts="texts" />
        </template>
    </Reader>
</template>
