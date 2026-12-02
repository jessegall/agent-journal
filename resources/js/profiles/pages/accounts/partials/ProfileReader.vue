<script setup lang="ts">
import SettingGroup from "@library/SettingGroup";
import ProfileSkills from "./ProfileSkills.vue";
import SettingRow from "@library/SettingRow";
import type { ProfileDetail, ProfileSkills as ProfileSkillsData } from "@library/CoreTypes";
import ProfileRules from "./ProfileRules.vue";

/**
 * One profile read in full: the key a start names, the kind of agent, the work it does, its preferred driver, how many run, the rules it works
 * under by group, and its scripts; a retired profile says only that.
 */
defineProps<{ profile: ProfileDetail; skills?: ProfileSkillsData }>();

const TIER_HELP = "A start runs the model of this tier, and any other model can be chosen.";
</script>

<template>
    <article class="space-y-4 p-4" data-profile-reader>
        <header>
            <h2 class="text-title font-semibold">{{ profile.label }}</h2>
            <template v-if="profile.description">
                <p class="text-text-2">{{ profile.description }}</p>
            </template>
        </header>
        <template v-if="profile.isRetired">
            <p class="text-text-2" data-profile-retired>This profile is retired.</p>
        </template>
        <template v-else>
            <SettingGroup label="Profile">
                <SettingRow title="Key" hint="The name an agent gives to start one of this profile.">
                    <span class="font-mono" data-profile-key>{{ profile.key }}</span>
                </SettingRow>
                <SettingRow title="Type" hint="The kind of agent it is.">{{ profile.type }}</SettingRow>
                <SettingRow title="Work it does" :hint="`${profile.tierDescription} ${TIER_HELP}`">{{
                    profile.tier
                }}</SettingRow>
                <template v-if="profile.preferredDriver">
                    <SettingRow
                        title="Preferred driver"
                        hint="The driver a start chooses first; you can still choose another."
                        >{{ profile.preferredDriver }}</SettingRow
                    >
                </template>
                <SettingRow title="How many run" hint="Whether one is reused or a new one starts for each job.">{{
                    profile.instances
                }}</SettingRow>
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
    </article>
</template>
