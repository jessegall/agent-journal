<script setup lang="ts">
import { computed } from "vue";
import AddEntry from "@components/form/AddEntry.vue";
import TitledSection from "@components/display/TitledSection.vue";
import IconText from "@components/text/IconText.vue";
import type { RequestPayload } from "@inertiajs/core";
import { translate } from "@shared/translate";
import type { AddressRequestData, ProfileAccessChoicesData, ProfileAccessData } from "@generated/types/profiles";
import ProfileAddresses from "./ProfileAddresses.vue";
import ProfileNameList from "./ProfileNameList.vue";
import ProfilePicker from "./ProfilePicker.vue";

/**
 * What a profile's agents may use: the driver's tools, the journal's tools and the folders they may change, each all or
 * a list, the addresses they may reach and what they may use of each grant. A change gives the whole access with that
 * one list changed. The shell writes anywhere, so a list of folders says so while the shell is allowed.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        access: ProfileAccessData;
        choices: ProfileAccessChoicesData;
        requests?: readonly AddressRequestData[];
    }>(),
    {
        requests: () => [],
    },
);

const FOLDER = [
    {
        label: translate("profiles.frontend.profile_access.folder"),
        placeholder: translate("profiles.frontend.profile_access.folder_placeholder"),
    },
];

// ----------[ Computed ]----------

const isShellAllowed = computed(() => props.access.tools.length === 0 || props.access.tools.includes("shell"));

// ----------[ Methods ]----------

function accessWith(field: "tools" | "journalTools" | "folders"): (values: string[]) => RequestPayload {
    return (values) => ({ access: { ...props.access, [field]: values } });
}

function grantWith(key: string): (values: string[]) => RequestPayload {
    return (values) => ({ access: { ...props.access, grants: { ...props.access.grants, [key]: values } } });
}
</script>

<template>
    <div class="px-6 py-4" data-profile-access>
        <TitledSection :title="translate('profiles.frontend.profile_access.title')" :level="3" compact>
            <ProfileNameList
                :title="translate('profiles.frontend.profile_access.tools')"
                :chosen="access.tools"
                :options="choices.tools"
                :all-label="translate('profiles.frontend.profile_access.all_tools')"
                field="access.tools"
                :change-of="accessWith('tools')"
            >
                <template #add="{ add }">
                    <ProfilePicker
                        :label="translate('profiles.frontend.profile_access.add_tool')"
                        :options="choices.tools"
                        :chosen="access.tools"
                        @pick="add"
                    />
                </template>
            </ProfileNameList>
            <ProfileNameList
                :title="translate('profiles.frontend.profile_access.journal_tools')"
                :chosen="access.journalTools"
                :options="choices.journalTools"
                :all-label="translate('profiles.frontend.profile_access.all_journal_tools')"
                field="access.journalTools"
                :change-of="accessWith('journalTools')"
            >
                <template #add="{ add }">
                    <ProfilePicker
                        :label="translate('profiles.frontend.profile_access.add_tool')"
                        :options="choices.journalTools"
                        :chosen="access.journalTools"
                        @pick="add"
                    />
                </template>
            </ProfileNameList>
            <ProfileNameList
                :title="translate('profiles.frontend.profile_access.folders')"
                :chosen="access.folders"
                :options="[]"
                :all-label="translate('profiles.frontend.profile_access.all_folders')"
                field="access.folders"
                :change-of="accessWith('folders')"
            >
                <template v-if="isShellAllowed" #note>
                    <IconText
                        icon="alert"
                        :text="translate('profiles.frontend.profile_access.shell_note')"
                        class="text-small text-tone-warn"
                        data-profile-shell-note
                    />
                </template>
                <template #add="{ add }">
                    <AddEntry
                        :label="translate('profiles.frontend.profile_access.add_folder')"
                        :fields="FOLDER"
                        @add="([folder], close) => add(folder ?? '', close)"
                    />
                </template>
            </ProfileNameList>
            <ProfileAddresses :access="access" :requests="requests" />
            <template v-for="grant in choices.grants" :key="grant.key">
                <ProfileNameList
                    :title="grant.label"
                    :chosen="access.grants[grant.key] ?? []"
                    :options="grant.options"
                    :field="`access.grants.${grant.key}`"
                    :change-of="grantWith(grant.key)"
                >
                    <template #add="{ add }">
                        <ProfilePicker
                            :label="translate('profiles.frontend.profile_access.add_grant')"
                            :options="grant.options"
                            :chosen="access.grants[grant.key] ?? []"
                            @pick="add"
                        />
                    </template>
                </ProfileNameList>
            </template>
        </TitledSection>
    </div>
</template>
