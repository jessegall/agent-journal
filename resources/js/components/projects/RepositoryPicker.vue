<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import { useHttp } from "@inertiajs/vue3";
import { useIntersectionObserver } from "@vueuse/core";
import ListBox from "@components/list/ListBox.vue";
import ListItem from "@components/list/ListItem.vue";
import SearchField from "@components/form/SearchField.vue";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Icon from "@components/icon/Icon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import { timeAgo } from "@shared/format";
import Stack from "@components/layout/Stack.vue";
import { githubRepositories } from "@/routes/connections/projects";
import type { RepositoryData, RepositoryPageData } from "@generated/types/connections";

/**
 * The repositories of the connected GitHub account to pick one from: searched by name across all of them, private
 * ones marked. It follows GitHub's own continuation (a next page or none, no count): a new search cancels, clears and
 * starts again, a failed page is read again from the same page, and a reply of an older search never appends.
 */
defineProps<{ connectHref?: string }>();
const selected = defineModel<RepositoryData | null>({ required: true });

// An empty search is no words at all, so the route reads the unsearched list.
const reading = useHttp<{ page: number; words: string }, RepositoryPageData>({ page: 1, words: "" }).transform(
    (data) => (data.words === "" ? { page: data.page } : data),
);
const repositories = ref<RepositoryData[]>([]);
const words = ref("");
const page = ref<RepositoryPageData | null>(null);
const isUnreadable = ref(false);
const listEnd = useTemplateRef<HTMLElement>("listEnd");
let searchGeneration = 0;

useIntersectionObserver(listEnd, (entries) => {
    if (entries.some((entry) => entry.isIntersecting)) readMore();
});

onMounted(() => search(""));
onBeforeUnmount(() => reading.cancel());

function search(searched: string): void {
    searchGeneration++;
    words.value = searched;
    repositories.value = [];
    page.value = null;
    selected.value = null;
    read(1, searched);
}

function readMore(): void {
    const current = page.value;
    if (reading.processing || isUnreadable.value || !current?.nextPage) return;
    read(current.nextPage, current.words);
}

function readAgain(): void {
    read(reading.page, reading.words);
}

function read(pageNumber: number, searched: string): void {
    reading.cancel();
    const generation = searchGeneration;
    reading.page = pageNumber;
    reading.words = searched;
    isUnreadable.value = false;
    void reading.get(githubRepositories().url, {
        onSuccess: (response) => take(response, generation),
        onError: refuse,
        onHttpException: refuse,
        onNetworkError: refuse,
    });
}

/** Adds a page of the current search; a repository already listed is replaced in place, never listed twice. */
function take(response: RepositoryPageData, generation: number): void {
    if (generation !== searchGeneration) return;
    page.value = response;
    const arrived = new Map(response.repositories.map((repository) => [repository.id, repository]));
    const kept = repositories.value.map((repository) => arrived.get(repository.id) ?? repository);
    const listed = new Set(kept.map((repository) => repository.id));
    repositories.value = [...kept, ...response.repositories.filter((repository) => !listed.has(repository.id))];
}

function refuse(): void {
    isUnreadable.value = true;
}
</script>

<template>
    <Stack gap="tight" class="min-h-0 flex-1" data-repository-picker>
        <SearchField
            v-model="words"
            inset
            label="Search your repositories"
            :search-delay="300"
            data-list-search
            @search="search"
        />
        <div class="min-h-0 flex-1 overflow-y-auto rounded-field border border-line">
            <ListBox label="Your repositories" size="bare">
                <template v-for="repository in repositories" :key="repository.id">
                    <ListItem variant="two" option :selected="selected?.id === repository.id" :aria-selected="selected?.id === repository.id"
                        :data-repository="repository.fullName" @click="selected = repository">
                        <template #lead>
                            <ListItemIcon name="github" :mark="repository.isPrivate ? 'locked' : null" mark-label="Private repository" />
                        </template>
                        <template #title><span class="font-mono">{{ repository.fullName }}</span></template>
                        <template #subline>
                            {{ [repository.description, repository.updatedAt && timeAgo(repository.updatedAt)].filter(Boolean).join(" · ") }}
                        </template>
                        <template v-if="selected?.id === repository.id" #trail><Icon name="tick" :size="14" /></template>
                    </ListItem>
                </template>
            </ListBox>
            <template v-if="isUnreadable">
                <EmptyState title="GitHub did not answer" icon="alert" data-repositories-unreadable>
                    <Button size="small" @click="readAgain">Try again</Button>
                    <template v-if="connectHref">
                        <Button size="small" :href="connectHref">Connect again</Button>
                    </template>
                </EmptyState>
            </template>
            <template v-else-if="page?.hasNextPage && repositories.length > 0">
                <div ref="listEnd" :key="page.page" class="flex justify-center p-2" data-list-end-loader>
                    <template v-if="reading.processing">
                        <ListSkeleton :count="2" variant="two" lead label="Loading more repositories" class="w-full" />
                    </template>
                    <template v-else>
                        <Button size="small" variant="bare" data-list-end-load @click="readMore">Load more</Button>
                    </template>
                </div>
            </template>
            <template v-else-if="reading.processing">
                <ListSkeleton :count="3" variant="two" lead label="Reading your repositories" />
            </template>
            <template v-else-if="repositories.length === 0">
                <EmptyState :title="words ? `No repository matches “${words}”` : 'No repositories found'" data-no-repositories>
                    <template v-if="words"><Button size="small" @click="search('')">Clear search</Button></template>
                </EmptyState>
            </template>
        </div>
    </Stack>
</template>
