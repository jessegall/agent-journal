<script setup lang="ts">
import type { ProfileNewPage, ProfileShowPage } from "@generated/types/profiles";
import NewProfile from "../components/reader/NewProfile.vue";
import ProfileReader from "../components/reader/ProfileReader.vue";
import { provideProfileWords } from "../composables/profileWords";
import { type FormParts, holdsForm } from "../profileForm";

/**
 * The form of a profile: empty on a page that has a new one to make, filled and saved in place on a page of one.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Partial<Pick<ProfileNewPage, "newProfile">> &
        Partial<Pick<ProfileShowPage, FormParts | "reader" | "panel" | "tabs" | "tab">> &
        Partial<Pick<ProfileShowPage, "words" | "formActions" | "formSections">>
>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Lifecycle ]----------

provideProfileWords(() => props.words);
</script>

<template>
    <template v-if="newProfile"><NewProfile :new-profile="newProfile" :form-sections="formSections" /></template>
    <template v-else-if="holdsForm(props)">
        <ProfileReader
            :reader="reader"
            :panel="panel"
            :profile="props.profile"
            :profile-agent="props.profileAgent"
            :profile-image="props.profileImage"
            :address-requests="props.addressRequests"
            :profile-options="props.profileOptions"
            :tabs="tabs"
            :tab="tab"
            :form-actions="formActions"
            :form-sections="formSections"
            v-bind="$attrs"
        />
    </template>
</template>
