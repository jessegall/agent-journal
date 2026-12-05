<script setup lang="ts">
import { ref } from "vue";
import { InfiniteScroll } from "@inertiajs/vue3";
import ListItem from "@components/list/ListItem.vue";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import SearchField from "@components/form/SearchField.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { IntegrationsPage } from "@generated/types/integrations";

type RepositoryPageData = IntegrationsPage["repositories"];

/**
 * The repositories the connected account can read, with a search over their names; GitHub's next page is added as the
 * list scrolls to its end, and a search starts the list over.
 */
const props = defineProps<{ page?: RepositoryPageData }>();
const emit = defineEmits<{ search: [words: string] }>();
const searchWords = ref(props.page?.words ?? "");
</script>

<template>
    <section class="space-y-2" data-github-repositories>
        <div class="flex items-center justify-between gap-3">
            <h3 class="font-medium">Repositories you can read</h3>
            <SearchField
                v-if="page"
                v-model="searchWords"
                inset
                label="Search repositories"
                :search-delay="300"
                data-list-search
                @search="(words) => emit('search', words)"
            />
            <SkeletonBar v-else height="tall" width="160px" />
        </div>
        <template v-if="page === undefined">
            <ListSkeleton trail label="Loading repositories" />
        </template>
        <template v-else>
            <InfiniteScroll
                data="repositories"
                only-next
                preserve-url
                as="ul"
                role="list"
                class="divide-y divide-border"
            >
                <template v-for="repository in page.repositories" :key="repository.id">
                    <li>
                        <ListItem static :data-github-repository="repository.fullName">
                            <template #title
                                ><span class="font-mono">{{ repository.fullName }}</span></template
                            >
                            <template v-if="repository.isPrivate" #trail
                                ><StateBadge label="Private" tone="quiet"
                            /></template>
                        </ListItem>
                    </li>
                </template>
                <template #loading>
                    <ListSkeleton trail label="Loading more repositories" />
                </template>
            </InfiniteScroll>
        </template>
        <template v-if="page && page.repositories.length === 0">
            <p class="text-small text-text-3" data-github-no-repositories>No repository matches.</p>
        </template>
    </section>
</template>
