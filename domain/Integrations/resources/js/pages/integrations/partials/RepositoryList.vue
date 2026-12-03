<script setup lang="ts">
import Button from "@library/Button";
import ListRow from "@library/ListRow";
import ListSearch from "@library/ListSearch";
import StateBadge from "@library/StateBadge";
import type { IntegrationsPage } from "@generated/types/integrations";

type RepositoryPageData = NonNullable<IntegrationsPage["repositories"]>;

/**
 * A page of the repositories the connected account can read, with a search over their names and More for GitHub's
 * next page.
 */
defineProps<{ page: RepositoryPageData }>();
const emit = defineEmits<{ read: [page: number, words: string] }>();
</script>

<template>
    <section class="space-y-2" data-github-repositories>
        <div class="flex items-center justify-between gap-3">
            <h3 class="font-medium">Repositories you can read</h3>
            <ListSearch label="Search repositories" :words="page.words" @search="(words) => emit('read', 1, words)" />
        </div>
        <ul role="list" class="divide-y divide-border">
            <template v-for="repository in page.repositories" :key="repository.id">
                <li>
                    <ListRow static :data-github-repository="repository.fullName">
                        <template #title><span class="font-mono">{{ repository.fullName }}</span></template>
                        <template v-if="repository.isPrivate" #trail><StateBadge label="Private" tone="quiet" /></template>
                    </ListRow>
                </li>
            </template>
        </ul>
        <template v-if="page.repositories.length === 0">
            <p class="text-small text-text-3" data-github-no-repositories>No repository on this page matches.</p>
        </template>
        <template v-if="page.hasNextPage">
            <Button size="small" data-github-more @click="emit('read', page.page + 1, page.words)">More</Button>
        </template>
    </section>
</template>
