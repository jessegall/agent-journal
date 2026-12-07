<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from "vue";
import { useHttp } from "@inertiajs/vue3";
import ListEndLoader from "@components/list/ListEndLoader.vue";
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
 * ones marked, the next page read at the list's own bottom. Add project opens from several pages, so it reads them
 * from their own route rather than a page's props; a new search cancels the read still running.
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

onMounted(() => read(1, ""));
onBeforeUnmount(() => reading.cancel());

function search(searched: string): void {
    repositories.value = [];
    page.value = null;
    selected.value = null;
    read(1, searched);
}

function readMore(): void {
    if (!reading.processing && page.value !== null) read(page.value.page + 1, words.value);
}

function readAgain(): void {
    read(reading.page, words.value);
}

function read(pageNumber: number, searched: string): void {
    reading.cancel();
    words.value = searched;
    reading.page = pageNumber;
    reading.words = searched;
    isUnreadable.value = false;
    void reading.get(githubRepositories().url, { onSuccess: take, onError: refuse, onHttpException: refuse, onNetworkError: refuse });
}

function take(response: RepositoryPageData): void {
    page.value = response;
    repositories.value = response.page === 1 ? response.repositories : [...repositories.value, ...response.repositories];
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
                <ListEndLoader :key="page.page" :is-loading="reading.processing" automatic @load="readMore">
                    <template #loading>
                        <ListSkeleton :count="2" variant="two" lead label="Loading more repositories" class="w-full" />
                    </template>
                </ListEndLoader>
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
