<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import PageTabs from "@components/tabs/PageTabs.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ProfileShowPage } from "@generated/types/profiles";
import ProfileAccess from "./ProfileAccess.vue";
import ProfileOverview from "./ProfileOverview.vue";
import ProfileWords from "./ProfileWords.vue";
import ProfileStartedAgents from "./ProfileStartedAgents.vue";
import { useProfileWords } from "../../composables/profileWords";
import type { FormParts } from "../../profileForm";

/**
 * The parts of a profile's page, each with its own address: its overview, the brief its agents read and its access.
 */

// ----------[ Setup ]----------

defineProps<Required<Pick<ProfileShowPage, "tabs" | "tab" | FormParts>>>();

// ----------[ Composables ]----------

const word = useProfileWords();
</script>

<template>
    <template v-if="tabs.length > 0">
        <div class="flex items-center justify-between gap-2 border-b border-line pr-6 pb-2.5 pl-3.5">
            <PageTabs :tabs="tabs" :label="word('profile_reader.type')" />
            <Link
                :href="profileOptions.agentsHref"
                class="text-small whitespace-nowrap text-text-3 tabular-nums underline-offset-3 hover:text-text hover:underline"
                data-profile-agents
            >
                {{ profile.top.agentsLabel }}
            </Link>
        </div>
    </template>
    <SwitchCase :value="tab">
        <template #all>
            <ProfileOverview :profile="profile" :agent="profileAgent" :image="profileImage" />
            <div class="px-6 py-3.5">
                <ProfileWords
                    :parts="['brief']"
                    :brief="profile.top.brief"
                    :brief-html="profile.top.briefHtml"
                    :placeholders="profileOptions.placeholders"
                />
            </div>
            <ProfileAccess :access="profile.access" :choices="profileOptions.choices" :requests="addressRequests" />
            <ProfileStartedAgents :access="profile.access" />
        </template>
        <template #overview>
            <ProfileOverview :profile="profile" :agent="profileAgent" :image="profileImage" />
        </template>
        <template #brief>
            <div class="px-6 py-3.5">
                <ProfileWords
                    :parts="['brief']"
                    :brief="profile.top.brief"
                    :brief-html="profile.top.briefHtml"
                    :placeholders="profileOptions.placeholders"
                />
            </div>
        </template>
        <template #access>
            <ProfileAccess :access="profile.access" :choices="profileOptions.choices" :requests="addressRequests" />
            <ProfileStartedAgents :access="profile.access" />
        </template>
    </SwitchCase>
</template>
