<script setup lang="ts">
import { onMounted, ref } from "vue";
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
import { connectionsGithubRepositories, load, LoaderCancelled, type LoaderAnswer } from "@shared/loaders";
import type { RepositoryData, RepositoryPageData } from "@generated/types/connections";

/**
 * The repositories of the connected GitHub account to pick one from: searched by name across all of them, private
 * ones marked, the next page read at the list's own bottom.
 */
defineProps<{ connectHref?: string }>();
const chosen = defineModel<RepositoryData | null>({ required: true });

const repositories = ref<RepositoryData[]>([]);
const words = ref("");
const page = ref<RepositoryPageData | null>(null);
const isReading = ref(false);
const isUnreadable = ref(false);
let currentRead = 0;
let requestedPage = 1;

onMounted(() => read(1, ""));

function search(searched: string): void {
    repositories.value = [];
    page.value = null;
    chosen.value = null;
    read(1, searched);
}

function readMore(): void {
    if (!isReading.value && page.value !== null) read(page.value.page + 1, words.value);
}

function read(pageNumber: number, searched: string): void {
    const request = ++currentRead;
    requestedPage = pageNumber;
    words.value = searched;
    isReading.value = true;
    isUnreadable.value = false;
    load(connectionsGithubRepositories, { page: pageNumber, words: searched }).then(
        (reply) => { if (request === currentRead) take(reply); },
        (error: Error) => { if (request === currentRead) refuse(error); },
    );
}

function take(reply: LoaderAnswer<RepositoryPageData>): void {
    isReading.value = false;

    if (reply.status !== "ok") {
        isUnreadable.value = true;

        return;
    }

    page.value = reply.value;
    repositories.value = [...repositories.value, ...reply.value.repositories];
}

function refuse(error: Error): void {
    isReading.value = false;
    if (!(error instanceof LoaderCancelled)) isUnreadable.value = true;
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
                    <ListItem variant="two" option :selected="chosen?.id === repository.id" :aria-selected="chosen?.id === repository.id"
                        :data-repository="repository.fullName" @click="chosen = repository">
                        <template #lead>
                            <ListItemIcon name="github" :mark="repository.isPrivate ? 'locked' : null" mark-label="Private repository" />
                        </template>
                        <template #title><span class="font-mono">{{ repository.fullName }}</span></template>
                        <template #subline>
                            {{ [repository.description, repository.updatedAt && timeAgo(repository.updatedAt)].filter(Boolean).join(" · ") }}
                        </template>
                        <template v-if="chosen?.id === repository.id" #trail><Icon name="tick" :size="14" /></template>
                    </ListItem>
                </template>
            </ListBox>
            <template v-if="isUnreadable">
                <EmptyState title="GitHub did not answer" icon="alert" data-repositories-unreadable>
                    <Button size="small" @click="read(requestedPage, words)">Try again</Button>
                    <template v-if="connectHref">
                        <Button size="small" :href="connectHref">Connect again</Button>
                    </template>
                </EmptyState>
            </template>
            <template v-else-if="page?.hasNextPage && repositories.length > 0">
                <ListEndLoader :key="page.page" :is-loading="isReading" automatic @load="readMore">
                    <template #loading>
                        <ListSkeleton :count="2" variant="two" lead label="Loading more repositories" class="w-full" />
                    </template>
                </ListEndLoader>
            </template>
            <template v-else-if="isReading">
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
