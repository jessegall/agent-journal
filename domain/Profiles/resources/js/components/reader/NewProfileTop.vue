<script setup lang="ts">
import { onMounted, useTemplateRef } from "vue";
import { translate } from "@shared/translate";
import type { ProfileChoiceData } from "@generated/types/profiles";
import PlaceholderMenu from "./PlaceholderMenu.vue";
import ProfileError from "./ProfileError.vue";
import ProfileTextField from "./ProfileTextField.vue";

/**
 * The top of a new profile's page: its name, which has the cursor first, and its brief, then the number it gets and the
 * placeholders its brief can name.
 */

// ----------[ Setup ]----------

defineProps<{
    meta: string;
    placeholders: readonly ProfileChoiceData[];
    nameError: string | null;
    briefError: string | null;
}>();

const name = defineModel<string>("name", { required: true });
const brief = defineModel<string>("brief", { required: true });

// ----------[ State ]----------

const nameField = useTemplateRef<InstanceType<typeof ProfileTextField>>("nameField");

// ----------[ Lifecycle ]----------

onMounted(focusName);

// ----------[ Methods ]----------

function focusName(): void {
    (nameField.value?.$el as HTMLElement | undefined)?.focus();
}

function insert(words: string): void {
    brief.value = brief.value === "" ? words : `${brief.value} ${words}`;
}

// ----------[ Exports ]----------

defineExpose({
    focusName,
});
</script>

<template>
    <div class="flex flex-col gap-1 px-4 pt-5 pb-4" data-new-profile-top>
        <ProfileTextField
            ref="nameField"
            v-model="name"
            :label="translate('profiles.frontend.new_profile.name')"
            :placeholder="translate('profiles.frontend.new_profile.name')"
            :is-refused="nameError !== null"
            is-title
            data-new-profile-name
        />
        <ProfileError :text="nameError" class="px-2" />
        <ProfileTextField
            v-model="brief"
            :label="translate('profiles.frontend.new_profile.brief')"
            :placeholder="translate('profiles.frontend.new_profile.brief')"
            :is-refused="briefError !== null"
            class="min-h-13"
            data-new-profile-brief
        />
        <ProfileError :text="briefError" class="px-2" />
        <div class="flex flex-wrap items-center gap-1.5 px-2 text-small text-text-3">
            <span>{{ meta }}</span>
            <span aria-hidden="true">·</span>
            <span>{{ translate("profiles.frontend.new_profile.unsaved") }}</span>
            <PlaceholderMenu :placeholders="placeholders" @pick="insert" />
        </div>
    </div>
</template>
