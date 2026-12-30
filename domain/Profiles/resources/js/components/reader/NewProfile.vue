<script setup lang="ts">
import { nextTick, onMounted, useTemplateRef } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Reader from "@components/reader/Reader.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import { provideRecordNavigation, useRecordNavigation } from "@components/reader/recordNavigation";
import TitledSection from "@components/display/TitledSection.vue";
import SwitchLine from "@components/form/SwitchLine.vue";
import { translate } from "@shared/translate";
import type { ProfileNewPage } from "@generated/types/profiles";
import { useProfileDraft } from "../../composables/profileDraft";
import { refusalOf } from "../../composables/profileSaves";
import ProfileModels from "./ProfileModels.vue";
import ProfileWords from "./ProfileWords.vue";
import { index as accounts } from "@generated/routes/accounts";
import { useProfileWords } from "../../composables/profileWords";

/**
 * A new profile, filled in on a page laid out as a profile's own. Nothing is saved until Create, which locks the fields
 * and opens the profile's page; Cancel goes back to the list, as Back does where there is no room for it.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<ProfileNewPage, "newProfile"> & Partial<Pick<ProfileNewPage, "formSections">>>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const words = useTemplateRef<InstanceType<typeof ProfileWords>>("words");

// ----------[ Composables ]----------

const word = useProfileWords();
const list = useRecordNavigation();
const { draft, agent, isCreating, refusals, create } = useProfileDraft(() => props.newProfile);

// ----------[ Lifecycle ]----------

provideRecordNavigation(() => ({ back: list.value.back, close: list.value.back }));

onMounted(() => words.value?.focusName());

// ----------[ Methods ]----------

async function showRefusal(): Promise<void> {
    if (refusalOf(refusals.value, "name") === null) return;

    await nextTick();
    words.value?.focusName();
}
</script>

<template>
    <Reader>
        <template #header>
            <RecordHeader :title="word('new_profile.title')" icon="id-card" title-on-page="none">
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
                        :pending-label="word('new_profile.creating')"
                        data-new-profile-create
                        @click="create(showRefusal)"
                    >
                        {{ word("new_profile.create") }}
                    </PrimaryButton>
                </template>
            </RecordHeader>
        </template>
        <fieldset
            :disabled="isCreating"
            class="min-w-0 pb-7 transition-opacity disabled:opacity-55 motion-reduce:transition-none"
            data-new-profile
        >
            <div class="px-6 pt-5">
                <ProfileWords
                    ref="words"
                    :parts="['name', 'description', 'brief']"
                    :name="draft.name"
                    :description="draft.description"
                    :brief="draft.brief"
                    :placeholders="newProfile.placeholders"
                    is-boxed
                />
            </div>
            <div class="mx-6 divide-y divide-line">
                <ProfileModels :agent="agent" :accounts-href="accounts.url()" />
                <div class="py-3.5" data-new-profile-access>
                    <TitledSection :title="word('new_profile.access')" :level="3" compact>
                        <SwitchLine
                            :label="word('profile_access.only_reads')"
                            :model-value="draft.access.onlyReads"
                            class="-mx-2 w-[calc(100%+1rem)]!"
                            @update:model-value="
                                (onlyReads: boolean) => (draft.access = { ...draft.access, onlyReads })
                            "
                        />
                    </TitledSection>
                </div>
            </div>
            <template v-for="section in formSections" :key="section.path">
                <div class="px-6 pt-4">
                    <PageComponent :named="section" />
                </div>
            </template>
        </fieldset>
    </Reader>
</template>
