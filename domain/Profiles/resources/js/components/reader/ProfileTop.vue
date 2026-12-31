<script setup lang="ts">
import type { ProfileTopData } from "@generated/types/profiles";
import ProfileWords from "./ProfileWords.vue";

/**
 * The top of a profile's page: its name and what it is for, written in place.
 */

// ----------[ Setup ]----------

defineProps<{
    top: ProfileTopData;
}>();
</script>

<template>
    <div class="px-[15px] pt-5 pb-3" data-profile-top>
        <ProfileWords :parts="['name', 'description']" :name="top.name" :description="top.description ?? ''" />
    </div>
</template>
