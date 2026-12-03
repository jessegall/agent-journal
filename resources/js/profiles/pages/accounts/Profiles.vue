<script setup lang="ts">
import ListPageLayout from "@library/ListPageLayout";
import type { ListPageItem } from "@library/listPageConfig";
import { profile, profiles as profilesRoute } from "@generated/routes/accounts";
import type { ProfilesPage } from "@library/CoreTypes";
import ProfileReader from "./partials/ProfileReader.vue";

/**
 * The profiles, each a kind of subagent, and the one the address names read beside them.
 */
defineProps<{
    profiles: NonNullable<ProfilesPage["profiles"]>;
    shown?: ProfilesPage["shown"];
    skills?: ProfilesPage["skills"];
}>();

type ProfileRow = NonNullable<ProfilesPage["profiles"]>[number];

function rowOf(row: ProfileRow): ListPageItem {
    return { key: row.key, label: row.label, subline: row.description, href: profile.url(row.key) };
}

</script>

<template>
    <ListPageLayout
        title="Profiles"
        :items="profiles"
        :row-of="rowOf"
        :selected-key="shown?.key"
        :list-href="profilesRoute.url()"
        :is-reader-shown="Boolean(shown)"
        :empty="{
            icon: 'users',
            title: 'No profiles yet',
            text: 'A profile is a kind of subagent: the driver it runs, its models, its rules and whom it answers to.',
        }"
        :start="{
            icon: 'agents',
            title: 'Profiles',
            text: 'A profile is a kind of agent: what it runs on, its skills and its rules. Choose one to read it.',
        }"
        data-profiles
    >
        <template v-if="shown" #reader><ProfileReader :profile="shown" :skills="skills" /></template>
    </ListPageLayout>
</template>
