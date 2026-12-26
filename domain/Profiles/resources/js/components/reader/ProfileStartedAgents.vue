<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import SettingLine from "@components/form/SettingLine.vue";
import Toggle from "@components/form/Toggle.vue";
import { translate } from "@shared/translate";
import type { ProfileAccessData } from "@generated/types/profiles";
import { useProfileSave } from "@domain/profiles/composables/profileSaves";
import ProfileError from "./ProfileError.vue";

/**
 * Whether a profile's agents may start children of the journal, and of their own driver, which needs the journal's;
 * turning the journal's off turns the driver's off with it. Each switch changes the profile at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    access: ProfileAccessData;
}>();

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave("access.canStartAgents");

// ----------[ Methods ]----------

function flipJournal(isOn: boolean): void {
    const native = isOn && props.access.canStartNativeAgents;

    save({ access: { ...props.access, canStartAgents: isOn, canStartNativeAgents: native } });
}

function flipNative(isOn: boolean): void {
    save({ access: { ...props.access, canStartNativeAgents: isOn } });
}
</script>

<template>
    <div class="px-6 py-4" data-profile-started-agent>
        <TitledSection :title="translate('profiles.frontend.profile_started_agents.title')" :level="3" compact>
            <template #aside><SaveMark :status="status" /></template>
            <div class="-mx-2 flex flex-col">
                <SettingLine :label="translate('profiles.frontend.profile_started_agents.journal')">
                    <Toggle
                        :label="translate('profiles.frontend.profile_started_agents.journal')"
                        :model-value="access.canStartAgents"
                        data-profile-journal-started-agent
                        @update:model-value="flipJournal"
                    />
                </SettingLine>
                <SettingLine :label="translate('profiles.frontend.profile_started_agents.native')">
                    <template v-if="!access.canStartAgents">
                        <span class="text-small text-text-3">
                            {{ translate("profiles.frontend.profile_started_agents.needs_journal") }}
                        </span>
                    </template>
                    <Toggle
                        :label="translate('profiles.frontend.profile_started_agents.native')"
                        :model-value="access.canStartNativeAgents"
                        :disabled="!access.canStartAgents"
                        data-profile-native-started-agent
                        @update:model-value="flipNative"
                    />
                </SettingLine>
            </div>
            <ProfileError :text="error" />
        </TitledSection>
    </div>
</template>
