<script setup lang="ts">
import { computed } from "vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import Reader from "@components/reader/Reader.vue";
import RecordActions from "@components/reader/RecordActions.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import ShippedComparison from "@components/shipped/ShippedComparison.vue";
import ShippedMark from "@components/shipped/ShippedMark.vue";
import { useShippedView } from "@components/shipped/useShippedView";
import { shownRecordOf, type RecordParts } from "@components/reader/shownRecord";
import { provideReaderPart } from "@components/reader/readerPart";
import { provideActionScope } from "@shared/usePageActions";
import type { ProfileShowPage } from "@generated/types/profiles";
import { provideProfileSaves } from "../../composables/profileSaves";
import OptionalPagePanel from "./OptionalPagePanel.vue";
import ProfileTabs from "./ProfileTabs.vue";
import ProfileTop from "./ProfileTop.vue";
import { useProfileWords } from "../../composables/profileWords";
import type { FormParts } from "../../profileForm";

/**
 * A profile beside its list, edited where it stands: its name and what it is for on top, then its overview, brief or
 * access. Every change
 * saves at once, and the bar shows the latest save. A removed profile is shown, not changed. Its panel stands beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Partial<RecordParts> &
        Pick<ProfileShowPage, FormParts> &
        Partial<
            Pick<ProfileShowPage, "reader" | "panel" | "tabs" | "tab" | "formActions" | "formSections" | "originals">
        >
>();

defineOptions({
    inheritAttrs: false,
});

const LATEST = provideProfileSaves(() => props.profileOptions.updateHref);

// ----------[ Composables ]----------

const word = useProfileWords();
const shipped = useShippedView(() => props.profile.shipped);

// ----------[ Computed ]----------

const record = computed(() => (props.reader ? shownRecordOf(props.reader, props) : null));

// ----------[ Lifecycle ]----------

provideReaderPart();
provideActionScope(() => props.recordActions?.forms ?? []);
</script>

<template>
    <OptionalPagePanel :panel="panel">
        <template v-if="shipped.isOpen.value && profile.shipped">
            <ShippedComparison
                :name="profile.top.name"
                :state="profile.shipped"
                :parts="originals"
                @close="shipped.close"
            />
        </template>
        <Reader v-else>
            <template #header>
                <RecordHeader
                    :title="word('profile_reader.type')"
                    :icon="reader?.icon ?? 'id-card'"
                    :context-menu="reader?.contextMenu"
                    title-on-page="none"
                >
                    <SaveMark :status="LATEST" />
                    <template v-if="profile.shipped">
                        <ShippedMark :state="profile.shipped" @view="shipped.open" />
                    </template>
                    <RecordActions v-if="record" :reader="record" />
                    <PageActionButton v-for="action in formActions" :key="action.label" :action="action" />
                </RecordHeader>
            </template>
            <fieldset :disabled="!profile.isEditable" class="min-w-0 pb-7" data-profile-page>
                <ProfileTop :top="profile.top" />
                <ProfileTabs
                    :tabs="tabs ?? []"
                    :tab="tab ?? 'all'"
                    :profile="profile"
                    :profile-agent="profileAgent"
                    :profile-image="profileImage"
                    :address-requests="addressRequests"
                    :profile-options="profileOptions"
                />
                <template v-if="record?.sectionPart">
                    <div class="px-6 pt-4">
                        <PageComponent :named="record.sectionPart.component" :part="record.sectionPart" :text="null" />
                    </div>
                </template>
                <div v-for="section in formSections" :key="section.path" class="px-6 pt-4">
                    <PageComponent :named="section" v-bind="$attrs" />
                </div>
            </fieldset>
        </Reader>
        <template #panel>
            <PageComponent v-if="panel?.component" :named="panel.component" v-bind="$attrs" />
        </template>
    </OptionalPagePanel>
</template>
