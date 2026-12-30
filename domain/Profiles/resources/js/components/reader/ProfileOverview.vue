<script setup lang="ts">
import { index as accounts } from "@generated/routes/accounts";
import type { ProfileAgentData, ProfileImageData, ProfilePageData } from "@generated/types/profiles";
import ProfileChecks from "./ProfileChecks.vue";
import ProfileImage from "./ProfileImage.vue";
import ProfileModels from "./ProfileModels.vue";
import ProfileSkills from "./ProfileSkills.vue";

/**
 * The overview of a profile: what its agents run on, the skills they read first, its checks and its image.
 */

// ----------[ Setup ]----------

defineProps<{
    profile: ProfilePageData;
    agent: ProfileAgentData;
    image: ProfileImageData;
}>();
</script>

<template>
    <div class="mx-6 divide-y divide-line">
        <template v-if="profile.top.broughtBy">
            <p class="py-3 text-sm text-muted">{{ profile.top.broughtBy }}</p>
        </template>
        <ProfileModels :agent="agent" :accounts-href="accounts.url()" :reset="profile.resetModels" />
        <ProfileSkills :skills="profile.skills" :reset="profile.resetSkills" />
        <ProfileChecks :requirements="profile.requirements" />
        <ProfileImage :image="image" />
    </div>
</template>
