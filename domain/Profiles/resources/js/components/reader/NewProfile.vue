<script setup lang="ts">
import { nextTick, useTemplateRef, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Reader from "@components/reader/Reader.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import { provideRecordNavigation, useRecordNavigation } from "@components/reader/recordNavigation";
import TwoColumns from "@components/layout/TwoColumns.vue";
import { translate } from "@shared/translate";
import type { ProfileNewPage } from "@generated/types/profiles";
import { useProfileDraft } from "../../composables/profileDraft";
import { refusalOf } from "../../composables/profileSaves";
import NewProfileTop from "./NewProfileTop.vue";
import ProfileAccess from "./ProfileAccess.vue";
import ProfileAgent from "./ProfileAgent.vue";
import ProfileChecks from "./ProfileChecks.vue";
import ProfileImage from "./ProfileImage.vue";
import ProfileStartedAgents from "./ProfileStartedAgents.vue";

/**
 * A new profile, filled in on a page laid out as a profile's own. Nothing is saved until Create, which locks the fields
 * and opens the profile's page; Cancel goes back to the list, as Back does where there is no room for it.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<ProfileNewPage, "newProfile">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const top = useTemplateRef<InstanceType<typeof NewProfileTop>>("top");

// ----------[ Composables ]----------

const list = useRecordNavigation();
const { draft, agent, image, refusals, isCreating, settle, create } = useProfileDraft(() => props.newProfile);

// ----------[ Watchers ]----------

watch(
    () => draft.name,
    () => settle("name"),
);

watch(
    () => draft.brief,
    () => settle("brief"),
);

// ----------[ Lifecycle ]----------

provideRecordNavigation(() => ({ back: list.value.back, close: list.value.back }));

// ----------[ Methods ]----------

async function showRefusal(): Promise<void> {
    if (refusalOf(refusals.value, "name") === null) return;

    await nextTick();
    top.value?.focusName();
}
</script>

<template>
    <Reader>
        <template #header>
            <RecordHeader :title="translate('profiles.frontend.new_profile.title')" icon="id-card" title-on-page="none">
                <template #close>
                    <span class="@max-2xl/page:hidden">
                        <GhostButton
                            :href="isCreating ? undefined : list.back?.href"
                            :disabled="isCreating"
                            data-new-profile-cancel
                        >
                            {{ translate("core.frontend.words.cancel") }}
                        </GhostButton>
                    </span>
                    <PrimaryButton
                        class="min-w-19"
                        :pending="isCreating"
                        :pending-label="translate('profiles.frontend.new_profile.creating')"
                        data-new-profile-create
                        @click="create(showRefusal)"
                    >
                        {{ translate("profiles.frontend.new_profile.create") }}
                    </PrimaryButton>
                </template>
            </RecordHeader>
        </template>
        <fieldset
            :disabled="isCreating"
            class="min-w-0 pb-7 transition-opacity disabled:opacity-55 motion-reduce:transition-none"
            data-new-profile
        >
            <NewProfileTop
                ref="top"
                v-model:name="draft.name"
                v-model:brief="draft.brief"
                :meta="newProfile.meta"
                :placeholders="newProfile.placeholders"
                :name-error="refusalOf(refusals, 'name')"
                :brief-error="refusalOf(refusals, 'brief')"
            />
            <TwoColumns has-line>
                <template #main>
                    <ProfileAccess :access="draft.access" :choices="newProfile.choices" />
                    <ProfileChecks :requirements="draft.requirements" />
                </template>
                <template #side>
                    <ProfileAgent :agent="agent" />
                    <ProfileImage :image="image" />
                    <ProfileStartedAgents :access="draft.access" />
                </template>
            </TwoColumns>
        </fieldset>
    </Reader>
</template>
