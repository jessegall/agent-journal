<script setup lang="ts">
import SettingGroup from "@/components/library/SettingGroup.vue";
import SettingRow from "@/components/library/SettingRow.vue";
import type { ProfileDetail } from "@/generated/types/core";

/**
 * One profile read in full: the kind of agent, the work it does, its preferred driver, how many run, the rules it works
 * under by group, and its scripts; a retired profile says only that.
 */
defineProps<{ profile: ProfileDetail }>();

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
        <SettingRow title="Type" hint="The kind of agent it is.">{{ profile.type }}</SettingRow>
        <SettingRow title="Work it does" :hint="`${profile.tierDescription} ${TIER_HELP}`">{{ profile.tier }}</SettingRow>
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
      <SettingGroup label="Rules it works under">
        <template v-if="profile.rules === null || !profile.rules.isRead">
          <SettingRow title="Rules it works under" block>Rules not available</SettingRow>
        </template>
        <template v-else>
          <template v-for="group in profile.rules.groups" :key="group.label">
            <SettingRow :title="group.label" block>
              <template v-if="group.rules.length === 0">
                <span class="text-text-3">No rules</span>
              </template>
              <ol v-else class="space-y-1" data-profile-rules>
                <template v-for="rule in group.rules" :key="rule.number">
                  <li class="flex gap-2"><span class="text-text-3">{{ rule.number }}</span>{{ rule.text }}</li>
                </template>
              </ol>
            </SettingRow>
          </template>
        </template>
        <template v-if="profile.script">
          <SettingRow title="Scripts" block><pre class="overflow-x-auto font-mono text-small" data-profile-script>{{ profile.script }}</pre></SettingRow>
        </template>
      </SettingGroup>
    </template>
  </article>
</template>
