<script setup lang="ts">
import { ref, watch } from "vue";
import ListEndLoader from "@components/list/ListEndLoader.vue";
import ListItem from "@components/list/ListItem.vue";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import SearchField from "@components/form/SearchField.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { IntegrationsPage } from "@generated/types/integrations";

type RepositoryPageData = NonNullable<IntegrationsPage["repositories"]>;

/**
 * The repositories the connected account can read, with a search over their names; GitHub's next page is read at the
 * list's own bottom and added to it.
 */
const props = defineProps<{ page?: RepositoryPageData }>();
const emit = defineEmits<{ read: [page: number, words: string] }>();
const searchWords = ref(props.page?.words ?? "");

const repositories = ref<RepositoryPageData["repositories"]>([]);
const isLoading = ref(false);

watch(
    () => props.page,
    (page) => {
        if (page !== undefined) takePage(page);
    },
    { immediate: true },
);

/** The first page replaces the list, a later one adds to it. */
function takePage(page: RepositoryPageData): void {
    repositories.value = page.page === 1 ? page.repositories : [...repositories.value, ...page.repositories];
    isLoading.value = false;
}

function readNext(): void {
    const page = props.page;
    if (page === undefined) return;

    isLoading.value = true;
    emit("read", page.page + 1, page.words);
}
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
                @search="(words) => emit('read', 1, words)"
            />
            <SkeletonBar v-else height="tall" width="160px" />
        </div>
        <ListSkeleton v-if="page === undefined" trail label="Loading repositories" />
        <ul v-else role="list" class="divide-y divide-border">
            <template v-for="repository in repositories" :key="repository.id">
                <li>
                    <ListItem static :data-github-repository="repository.fullName">
                        <template #title><span class="font-mono">{{ repository.fullName }}</span></template>
                        <template v-if="repository.isPrivate" #trail><StateBadge label="Private" tone="quiet" /></template>
                    </ListItem>
                </li>
            </template>
        </ul>
        <template v-if="page && repositories.length === 0">
            <p class="text-small text-text-3" data-github-no-repositories>No repository matches.</p>
        </template>
        <template v-if="page?.hasNextPage">
            <ListEndLoader :is-loading="isLoading" @load="readNext" />
        </template>
    </section>
</template>
