<script setup lang="ts">
import { index as accounts } from "@generated/routes/accounts";
import type { ProfilePageData } from "@generated/types/profiles";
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
}>();
</script>

<template>
    <div class="mx-6 divide-y divide-line">
        <ProfileModels :agent="profile.agent" :accounts-href="accounts.url()" :reset="profile.resetModels" />
        <ProfileSkills :skills="profile.skills" :reset="profile.resetSkills" />
        <ProfileChecks :requirements="profile.requirements" />
        <ProfileImage :image="profile.image" />
    </div>
</template>
