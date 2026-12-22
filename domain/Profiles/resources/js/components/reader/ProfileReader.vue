<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import Reader from "@components/reader/Reader.vue";
import RecordActions from "@components/reader/RecordActions.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import { provideReaderPart } from "@components/reader/readerPart";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { provideActionScope } from "@shared/usePageActions";
import { translate } from "@shared/translate";
import type { ProfileShowPage } from "@generated/types/profiles";
import { useProfileDeletion } from "../../composables/profileDeletion";
import { provideProfileSaves } from "../../composables/profileSaves";
import ProfileAccess from "./ProfileAccess.vue";
import ProfileAgent from "./ProfileAgent.vue";
import ProfileChecks from "./ProfileChecks.vue";
import ProfileDanger from "./ProfileDanger.vue";
import ProfileImage from "./ProfileImage.vue";
import ProfileSaveMark from "./ProfileSaveMark.vue";
import ProfileSubagents from "./ProfileSubagents.vue";
import ProfileTop from "./ProfileTop.vue";

/**
 * A profile beside its list, edited where it stands: its name and brief on top, what its agents may use and the checks
 * before they stop in the main column, what they run on and start in beside it, and its delete at the end. Every change
 * saves at once, and the bar shows the latest save. A shipped profile is shown, not changed. Its panel stands beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<Required<ProfileShowPage>, "reader" | "panel" | "profile">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const latest = provideProfileSaves(() => props.profile.updateHref);
const {
    isPending: isDeleting,
    start: startDelete,
    undo: undoDelete,
} = useProfileDeletion(() => props.profile.deleteHref);

// ----------[ Lifecycle ]----------

provideReaderPart();
provideActionScope(() => props.reader.menu?.forms ?? []);
</script>

<template>
    <PagePanelLayout :panel="panel">
        <Reader>
            <template #header>
                <RecordHeader
                    :title="translate('profiles.frontend.profile_reader.kind')"
                    :icon="reader.icon"
                    :context-menu="reader.contextMenu"
                    :menu="reader.menu"
                    title-on-page="none"
                >
                    <ProfileSaveMark :status="latest" />
                    <RecordActions :reader="reader" />
                </RecordHeader>
            </template>
            <template v-if="isDeleting">
                <div class="flex items-center gap-3 px-6 py-8" data-profile-deleted>
                    <Icon name="trash" :size="18" class="text-text-3" />
                    <h2 class="flex-1 font-semibold">{{ translate("profiles.frontend.profile_danger.deleted") }}</h2>
                    <SecondaryButton size="small" data-profile-undo @click="undoDelete">
                        {{ translate("profiles.frontend.profile_danger.undo") }}
                    </SecondaryButton>
                </div>
            </template>
            <template v-else>
                <fieldset :disabled="!profile.isEditable" class="min-w-0 pb-7" data-profile-page>
                    <ProfileTop :top="profile.top" />
                    <div
                        class="border-t border-line @min-[700px]:grid @min-[700px]:grid-cols-[minmax(0,1fr)_300px] @min-[1100px]:grid-cols-[minmax(0,1fr)_360px]"
                    >
                        <div class="min-w-0 divide-y divide-line">
                            <ProfileAccess :access="profile.access" :choices="profile.choices" />
                            <ProfileChecks :requirements="profile.requirements" />
                        </div>
                        <div
                            class="min-w-0 divide-y divide-line border-t border-line @min-[700px]:border-t-0 @min-[700px]:border-l"
                        >
                            <ProfileAgent :agent="profile.agent" />
                            <ProfileImage :image="profile.image" />
                            <ProfileSubagents :access="profile.access" />
                        </div>
                    </div>
                    <template v-if="profile.isEditable">
                        <div class="border-y border-line">
                            <ProfileDanger :name="profile.top.name" @delete="startDelete" />
                        </div>
                    </template>
                    <template v-if="reader.sectionPart">
                        <div class="px-6 pt-4">
                            <PageComponent
                                :named="reader.sectionPart.component"
                                :part="reader.sectionPart"
                                :text="null"
                            />
                        </div>
                    </template>
                </fieldset>
            </template>
        </Reader>
        <template v-if="panel.component" #panel>
            <PageComponent :named="panel.component" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
