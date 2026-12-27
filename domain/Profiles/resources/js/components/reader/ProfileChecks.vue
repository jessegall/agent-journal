<script setup lang="ts">
import AddEntry from "@components/form/AddEntry.vue";
import IconButton from "@components/button/IconButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import { translate } from "@shared/translate";
import type { ProfileRequirementData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";

/**
 * The checks that must pass before an agent of a profile stops, each a name and a command with its remove, and the Add
 * of a new one; every change saves at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    requirements: readonly ProfileRequirementData[];
}>();

const FIELDS = [
    {
        label: translate("profiles.frontend.profile_checks.name"),
        placeholder: translate("profiles.frontend.profile_checks.name"),
    },
    {
        label: translate("profiles.frontend.profile_checks.command"),
        placeholder: translate("profiles.frontend.profile_checks.command"),
    },
];

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave("requirements");

// ----------[ Methods ]----------

function add([name, command]: string[], close: () => void): void {
    save({ requirements: [...props.requirements, { name, command }] }, close);
}

function remove(position: number): void {
    save({ requirements: props.requirements.filter((_, index) => index !== position) });
}
</script>

<template>
    <div class="px-6 py-4" data-profile-checks>
        <TitledSection
            :title="translate('profiles.frontend.profile_checks.title')"
            :level="3"
            :count="requirements.length"
            compact
        >
            <template #aside><SaveMark :status="status" /></template>
            <template v-if="requirements.length === 0">
                <p class="text-small text-text-3">{{ translate("profiles.frontend.profile_names.none") }}</p>
            </template>
            <ul class="flex flex-col">
                <template v-for="(requirement, position) in requirements" :key="requirement.name">
                    <li class="flex min-h-9 items-center gap-2 rounded-control px-1 hover:bg-hover" data-profile-check>
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="truncate text-field text-text">{{ requirement.name }}</span>
                            <code class="truncate text-small text-text-3">{{ requirement.command }}</code>
                        </span>
                        <IconButton
                            icon="close"
                            size="sm"
                            :label="translate('profiles.frontend.profile_names.remove', { name: requirement.name })"
                            @click="remove(position)"
                        />
                    </li>
                </template>
            </ul>
            <AddEntry :label="translate('profiles.frontend.profile_checks.add')" :fields="FIELDS" @add="add" />
            <ProfileError :text="error" />
        </TitledSection>
    </div>
</template>
