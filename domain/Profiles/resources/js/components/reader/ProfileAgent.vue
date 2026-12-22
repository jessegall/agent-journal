<script setup lang="ts">
import { computed } from "vue";
import TitledSection from "@components/display/TitledSection.vue";
import { translate } from "@shared/translate";
import type { ProfileAgentData } from "@generated/types/profiles";
import ProfilePick from "./ProfilePick.vue";

/**
 * What a profile's agents run on: its driver, and the model and effort the chosen driver offers. A new driver brings
 * its own model and effort.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agent: ProfileAgentData;
}>();

// ----------[ Computed ]----------

const driver = computed(() => props.agent.drivers.find((candidate) => candidate.value === props.agent.driver));
</script>

<template>
    <div class="px-6 py-4" data-profile-agent>
        <TitledSection :title="translate('profiles.frontend.profile_agent.title')" :level="3" compact>
            <div class="-mx-2 flex flex-col">
                <ProfilePick
                    name="driver"
                    :label="translate('profiles.frontend.profile_agent.driver')"
                    :value="agent.driver"
                    :options="agent.drivers"
                />
                <ProfilePick
                    name="model"
                    :label="translate('profiles.frontend.profile_agent.model')"
                    :value="agent.model"
                    :options="driver?.models ?? []"
                />
                <ProfilePick
                    name="effort"
                    :label="translate('profiles.frontend.profile_agent.effort')"
                    :value="agent.effort"
                    :options="driver?.efforts ?? []"
                />
            </div>
        </TitledSection>
    </div>
</template>
