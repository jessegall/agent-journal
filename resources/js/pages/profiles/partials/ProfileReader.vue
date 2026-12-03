<script setup lang="ts">
import Reader from "@components/reader/Reader.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import ProfileSkills from "./ProfileSkills.vue";
import SettingRow from "@components/display/SettingRow.vue";
import TextLink from "@components/Text/TextLink.vue";
import type { ProfileDetail, ProfileSkills as ProfileSkillsData } from "@shared/CoreTypes";
import type { ProfileSettingsEditorData } from "@generated/types/scripts";
import ProfileSettingsEditor from "./ProfileSettingsEditor.vue";
import ProfileRules from "./ProfileRules.vue";

/**
 * One profile read in full: the key a start names, the kind of agent, the work it does, its preferred driver, how many run, the rules it works
 * under by group, and its scripts; a retired profile says only that.
 */
defineProps<{ profile: ProfileDetail; skills?: ProfileSkillsData; editor?: ProfileSettingsEditorData }>();

const TIER_HELP = "A start runs the model of this tier, and any other model can be chosen.";
</script>

<template>
    <Reader compact :title="profile.label" :abstract="profile.description ?? undefined" data-profile-reader>
        <template v-if="profile.isRetired">
            <p class="text-text-2" data-profile-retired>This profile is retired.</p>
        </template>
        <template v-else>
            <ProfileSettingsEditor v-if="editor" :editor="editor" :skills="skills" />
            <SettingGroup label="Profile">
                <SettingRow v-if="editor" title="Script">
                    <TextLink :href="editor.scriptAddress">Open script editor</TextLink>
                </SettingRow>
                <SettingRow title="Key" hint="The name used to start an agent with this profile.">
                    <span class="font-mono" data-profile-key>{{ profile.key }}</span>
                </SettingRow>
                <SettingRow title="Type" hint="The kind of agent it is.">{{ profile.type }}</SettingRow>
                <SettingRow title="Work it does" :hint="`${profile.tierDescription} ${TIER_HELP}`">{{
                    profile.tier
                }}</SettingRow>
                <template v-if="profile.preferredDriver">
                    <SettingRow
                        title="Preferred driver"
                        hint="The default provider for new agents. You can choose another when starting one."
                        >{{ profile.preferredDriver }}</SettingRow
                    >
                </template>
            </SettingGroup>
            <template v-if="skills">
                <ProfileSkills :profile-key="profile.key" :profile-label="profile.label" :skills="skills" />
            </template>
            <SettingGroup label="Rules it works under">
                <ProfileRules :rules="profile.rules" />
                <template v-if="profile.script">
                    <SettingRow title="Scripts" block>
                        <pre class="overflow-x-auto font-mono text-small" data-profile-script>{{ profile.script }}</pre>
                    </SettingRow>
                </template>
            </SettingGroup>
        </template>
    </Reader>
</template>
