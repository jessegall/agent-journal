<script setup lang="ts">
import QuietSelect from "@components/form/QuietSelect.vue";
import SettingLine from "@components/form/SettingLine.vue";
import type { ProfileChoiceData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import ProfileSaveMark from "./ProfileSaveMark.vue";

/**
 * One choice of what a profile's agents run on, such as its model, as a quiet menu at the end of its line; choosing
 * another saves it at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    name: string;
    label: string;
    value: string;
    options: readonly ProfileChoiceData[];
}>();

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave(props.name);

// ----------[ Methods ]----------

function choose(value: string): void {
    if (value !== props.value) save({ [props.name]: value });
}
</script>

<template>
    <SettingLine :label="label" :data-profile-pick="name">
        <ProfileSaveMark :status="status" />
        <QuietSelect :label="label" :options="options" :model-value="value" @update:model-value="choose" />
    </SettingLine>
    <ProfileError :text="error" class="px-2 text-right" />
</template>
