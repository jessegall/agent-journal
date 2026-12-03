<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SettingRow from "@components/display/SettingRow.vue";
import type { SkillAccess, SkillRow } from "@shared/CoreTypes";

/**
 * One skill a profile's agents get: Access or Mandatory, and a cross that takes it away; the journal's own skill is
 * locked, as every profile reads it.
 */
defineProps<{ skill: SkillRow; access: SkillAccess; profileLabel: string }>();
const emit = defineEmits<{ choose: [access: SkillAccess]; takeAway: [] }>();

const CHOICES: readonly { value: SkillAccess; label: string }[] = [
    { value: "access", label: "Access" },
    { value: "mandatory", label: "Mandatory" },
];
</script>

<template>
    <SettingRow
        :title="skill.key"
        :hint="skill.isOn ? skill.description : 'Turned off on the Skills page: no agent gets it until it is on again.'"
    >
        <div class="flex items-center gap-2" :data-profile-skill="skill.key">
            <SegmentedControl
                :model-value="access"
                :label="`${profileLabel}: ${skill.key}`"
                :items="CHOICES"
                :disabled="skill.isAlwaysOn"
                @update:model-value="(chosen: SkillAccess) => emit('choose', chosen)"
            />
            <template v-if="skill.isAlwaysOn">
                <span
                    class="inline-flex size-5 shrink-0 items-center justify-center"
                    title="Every profile reads it"
                    aria-label="Every profile reads it"
                    data-skill-lock
                    ><Icon name="lock" size="sm"
                /></span>
            </template>
            <template v-else>
                <IconButton
                    icon="close"
                    size="sm"
                    :label="`Take ${skill.key} away from ${profileLabel}`"
                    @click="emit('takeAway')"
                />
            </template>
        </div>
    </SettingRow>
</template>
