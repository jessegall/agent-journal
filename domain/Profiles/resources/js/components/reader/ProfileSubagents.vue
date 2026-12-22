<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import SettingLine from "@components/form/SettingLine.vue";
import Toggle from "@components/form/Toggle.vue";
import { translate } from "@shared/translate";
import type { ProfileAccessData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileSaveMark from "./ProfileSaveMark.vue";

/**
 * Whether a profile's agents may start subagents of the journal, and of their own driver, which needs the journal's;
 * turning the journal's off turns the driver's off with it. Each switch saves at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    access: ProfileAccessData;
}>();

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave();

// ----------[ Methods ]----------

function flipJournal(isOn: boolean): void {
    const native = isOn && props.access.canDispatchNativeSubagents;

    save({ access: { ...props.access, canDispatchSubagents: isOn, canDispatchNativeSubagents: native } });
}

function flipNative(isOn: boolean): void {
    save({ access: { ...props.access, canDispatchNativeSubagents: isOn } });
}
</script>

<template>
    <div class="px-6 py-4" data-profile-subagents>
        <TitledSection :title="translate('profiles.frontend.profile_subagents.title')" :level="3" compact>
            <template #aside><ProfileSaveMark :status="status" /></template>
            <div class="-mx-2 flex flex-col">
                <SettingLine :label="translate('profiles.frontend.profile_subagents.journal')">
                    <Toggle
                        :label="translate('profiles.frontend.profile_subagents.journal')"
                        :model-value="access.canDispatchSubagents"
                        data-profile-journal-subagents
                        @update:model-value="flipJournal"
                    />
                </SettingLine>
                <SettingLine :label="translate('profiles.frontend.profile_subagents.native')">
                    <template v-if="!access.canDispatchSubagents">
                        <span class="text-small text-text-3">
                            {{ translate("profiles.frontend.profile_subagents.needs_journal") }}
                        </span>
                    </template>
                    <Toggle
                        :label="translate('profiles.frontend.profile_subagents.native')"
                        :model-value="access.canDispatchNativeSubagents"
                        :disabled="!access.canDispatchSubagents"
                        data-profile-native-subagents
                        @update:model-value="flipNative"
                    />
                </SettingLine>
            </div>
            <template v-if="error">
                <p role="alert" class="text-badge text-danger" data-profile-error>{{ error }}</p>
            </template>
        </TitledSection>
    </div>
</template>
