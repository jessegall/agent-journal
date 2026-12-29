<script setup lang="ts">
import { useTemplateRef } from "vue";
import AddEntry from "@components/form/AddEntry.vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import type { ProfileRequirementData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import { useProfileWords } from "../../composables/profileWords";

/**
 * The checks that must pass before an agent of a profile stops, each a name and a command with its remove, and the Add
 * of a new one; every change saves at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    requirements: readonly ProfileRequirementData[];
}>();

const word = useProfileWords();

const FIELDS = [
    {
        label: word("profile_checks.name"),
        placeholder: word("profile_checks.name"),
    },
    {
        label: word("profile_checks.command"),
        placeholder: word("profile_checks.command"),
    },
];

// ----------[ State ]----------

const entry = useTemplateRef<InstanceType<typeof AddEntry>>("entry");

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
    <div class="py-3.5" data-profile-checks>
        <TitledSection :title="word('profile_checks.title')" :level="3" compact>
            <template #beside>
                <span class="text-small text-text-3">{{ word("profile_checks.before") }}</span>
            </template>
            <template #aside>
                <SaveMark :status="status" />
                <GhostButton size="small" data-add-check @click="entry?.open()">
                    <Icon name="plus" :size="13" />
                    {{ word("profile_checks.add") }}
                </GhostButton>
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
                            :label="word('profile_names.remove', { name: requirement.name })"
                            @click="remove(position)"
                        />
                    </li>
                </template>
            </ul>
            <AddEntry
                ref="entry"
                :label="word('profile_checks.add')"
                :fields="FIELDS"
                is-button-elsewhere
                @add="add"
            />
            <ProfileError :text="error" />
        </TitledSection>
    </div>
</template>
