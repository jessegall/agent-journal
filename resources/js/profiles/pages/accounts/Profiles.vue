<script setup lang="ts">
import { Link, setLayoutProps } from "@inertiajs/vue3";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import StateBadge from "@library/StateBadge";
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

setLayoutProps({ title: "Profiles" });
</script>

<template>
    <template v-if="profiles.length === 0">
        <div class="relative h-full">
            <EmptyState
                title="No profiles yet"
                text="A profile is a kind of subagent: the driver it runs, its models, its rules and whom it answers to."
                icon="users"
                fill
            />
        </div>
    </template>
    <template v-else>
        <ListReaderLayout
            :narrow-shows="shown ? 'reader' : 'list'"
            :back="{ href: profilesRoute.url(), label: 'Profiles' }"
        >
            <template #top>
                <PageHeader title="Profiles" :count="profiles.length" />
            </template>
            <template #list>
                <ul role="list" data-profiles>
                    <template v-for="row in profiles" :key="row.key">
                        <li>
                            <Link :href="profile.url(row.key)" class="block" preserve-scroll>
                                <ListRow
                                    :variant="row.description ? 'two' : 'single'"
                                    :selected="row.key === shown?.key"
                                    opens
                                >
                                    <template #title>{{ row.label }}</template>
                                    <template #subline>{{ row.description }}</template>
                                </ListRow>
                            </Link>
                        </li>
                    </template>
                </ul>
            </template>
            <template #reader>
                <template v-if="shown">
                    <ProfileReader :profile="shown" :skills="skills" />
                </template>
                <template v-else>
                    <ReaderStart icon="agents" title="Profiles" text="A profile is a kind of agent: what it runs on, its skills and its rules. Choose one to read it." />
                </template>
            </template>
        </ListReaderLayout>
    </template>
</template>
