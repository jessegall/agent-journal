<script setup lang="ts">
import { computed } from "vue";
import AddEntry from "@components/form/AddEntry.vue";
import SettingLine from "@components/form/SettingLine.vue";
import Toggle from "@components/form/Toggle.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import TitledSection from "@components/display/TitledSection.vue";
import IconText from "@components/text/IconText.vue";
import type { RequestPayload } from "@inertiajs/core";
import type { AddressRequestData, ProfileAccessChoicesData, ProfileAccessData } from "@generated/types/profiles";
import { useProfileSave } from "@domain/profiles/composables/profileSaves";
import ProfileAddresses from "./ProfileAddresses.vue";
import ProfileError from "./ProfileError.vue";
import ProfileNameList from "./ProfileNameList.vue";
import ProfilePicker from "./ProfilePicker.vue";
import { useProfileWords } from "../../composables/profileWords";

/**
 * What a profile's agents may use: tools, folders, addresses and grants, each all or a list. A change gives the whole
 * access with that one list changed. The shell writes anywhere, which a list of folders names while it is allowed.
 */

// ----------[ Setup ]----------

const word = useProfileWords();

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
        label: word("profile_access.folder"),
        placeholder: word("profile_access.folder_placeholder"),
    },
];

const { status, error, save } = useProfileSave("access.onlyReads");

// ----------[ Computed ]----------

const isShellAllowed = computed(() => props.access.tools.length === 0 || props.access.tools.includes("shell"));

// ----------[ Methods ]----------

function flipReading(isOn: boolean): void {
    save({ access: { ...props.access, onlyReads: isOn } });
}

function flipCommitting(isOn: boolean): void {
    save({ access: { ...props.access, onlyCommits: isOn } });
}

function accessWith(field: "tools" | "journalTools" | "folders"): (values: string[]) => RequestPayload {
    return (values) => ({ access: { ...props.access, [field]: values } });
}

function grantWith(key: string): (values: string[]) => RequestPayload {
    return (values) => ({ access: { ...props.access, grants: { ...props.access.grants, [key]: values } } });
}
</script>

<template>
    <div class="px-6 py-4" data-profile-access>
        <TitledSection :title="word('profile_access.title')" :level="3" compact>
            <template #aside><SaveMark :status="status" /></template>
            <div class="-mx-2">
                <SettingLine :label="word('profile_access.only_reads')">
                    <Toggle
                        :label="word('profile_access.only_reads')"
                        :model-value="access.onlyReads"
                        data-profile-only-reads
                        @update:model-value="flipReading"
                    />
                </SettingLine>
            </div>
            <ProfileError :text="error" />
            <ProfileNameList
                :title="word('profile_access.tools')"
                :chosen="access.tools"
                :options="choices.tools"
                :all-label="word('profile_access.all_tools')"
                field="access.tools"
                :change-of="accessWith('tools')"
            >
                <template #add="{ add }">
                    <ProfilePicker
                        :label="word('profile_access.add_tool')"
                        :options="choices.tools"
                        :chosen="access.tools"
                        @pick="add"
                    />
                </template>
            </ProfileNameList>
            <template v-if="isShellAllowed && !access.onlyReads">
                <div class="-mx-2">
                    <SettingLine :label="word('profile_access.only_commits')">
                        <Toggle
                            :label="word('profile_access.only_commits')"
                            :model-value="access.onlyCommits"
                            data-profile-only-commits
                            @update:model-value="flipCommitting"
                        />
                    </SettingLine>
                </div>
            </template>
            <ProfileNameList
                :title="word('profile_access.journal_tools')"
                :chosen="access.journalTools"
                :options="choices.journalTools"
                :all-label="word('profile_access.all_journal_tools')"
                field="access.journalTools"
                :change-of="accessWith('journalTools')"
            >
                <template #add="{ add }">
                    <ProfilePicker
                        :label="word('profile_access.add_tool')"
                        :options="choices.journalTools"
                        :chosen="access.journalTools"
                        @pick="add"
                    />
                </template>
            </ProfileNameList>
            <template v-if="!access.onlyReads">
                <ProfileNameList
                    :title="word('profile_access.folders')"
                    :chosen="access.folders"
                    :options="[]"
                    :all-label="word('profile_access.all_folders')"
                    field="access.folders"
                    :change-of="accessWith('folders')"
                >
                    <template v-if="isShellAllowed" #note>
                        <IconText
                            icon="alert"
                            :text="word('profile_access.shell_note')"
                            class="text-small text-tone-warn"
                            data-profile-shell-note
                        />
                    </template>
                    <template #add="{ add }">
                        <AddEntry
                            :label="word('profile_access.add_folder')"
                            :fields="FOLDER"
                            @add="([folder], close) => add(folder ?? '', close)"
                        />
                    </template>
                </ProfileNameList>
            </template>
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
                            :label="word('profile_access.add_grant')"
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
