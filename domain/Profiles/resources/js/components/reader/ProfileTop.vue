<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { translate } from "@shared/translate";
import type { ProfileTopData } from "@generated/types/profiles";
import ProfileQuietText from "./ProfileQuietText.vue";

/**
 * The top of a profile's page: its name and its brief, written in place, then its number and its agents.
 */

// ----------[ Setup ]----------

defineProps<{
    top: ProfileTopData;
}>();
</script>

<template>
    <div class="flex flex-col gap-1 px-4 pt-5 pb-4" data-profile-top>
        <ProfileQuietText
            name="name"
            :value="top.name"
            :label="translate('profiles.frontend.profile_top.name')"
            is-title
        />
        <ProfileQuietText
            name="brief"
            :value="top.brief"
            :label="translate('profiles.frontend.profile_top.brief')"
            :placeholder="translate('profiles.frontend.profile_top.brief')"
        />
        <p class="flex items-center gap-1.5 px-2 text-small text-text-3">
            <span>{{ top.meta }}</span>
            <span aria-hidden="true">·</span>
            <Link :href="top.agentsHref" class="underline-offset-2 hover:text-text hover:underline" data-profile-agents>
                {{ top.agentsLabel }}
            </Link>
        </p>
    </div>
</template>
