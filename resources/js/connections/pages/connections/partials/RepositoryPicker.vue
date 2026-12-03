<script setup lang="ts">
import { onMounted, ref } from "vue";
import Button from "@library/Button";
import ListBox from "@library/ListBox";
import ListRow from "@library/ListRow";
import ListSearch from "@library/ListSearch";
import SkeletonLines from "@library/SkeletonLines";
import StateBadge from "@library/StateBadge";
import Stack from "@library/Stack";
import { connectionsGithubRepositories, load, LoaderCancelled, type LoaderAnswer } from "@library/loaders";
import type { RepositoryData, RepositoryPageData } from "@generated/types/connections";

/**
 * The repositories of the connected GitHub account to pick one from: searched by name across all of them, private
 * ones marked, More for the next page of the unsearched list.
 */
const chosen = defineModel<RepositoryData | null>({ required: true });

const repositories = ref<RepositoryData[]>([]);
const words = ref("");
const page = ref<RepositoryPageData | null>(null);
const isReading = ref(false);
const isUnreadable = ref(false);

onMounted(() => read(1, ""));

function search(searched: string): void {
    repositories.value = [];
    read(1, searched);
}

function readMore(): void {
    if (page.value !== null) read(page.value.page + 1, words.value);
}

function read(pageNumber: number, searched: string): void {
    words.value = searched;
    isReading.value = true;
    isUnreadable.value = false;
    load(connectionsGithubRepositories, { page: pageNumber, words: searched }).then(take, refuse);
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
        <ListSearch label="Search your repositories" :words="words" @search="search" />
        <div class="min-h-0 flex-1 overflow-y-auto rounded-field border border-line">
            <ListBox label="Your repositories" size="bare">
                <template v-for="repository in repositories" :key="repository.id">
                    <ListRow option :selected="chosen?.id === repository.id" :aria-selected="chosen?.id === repository.id"
                        :data-repository="repository.fullName" @click="chosen = repository">
                        <template #title><span class="font-mono">{{ repository.fullName }}</span></template>
                        <template v-if="repository.isPrivate" #trail><StateBadge label="Private" tone="quiet" /></template>
                    </ListRow>
                </template>
            </ListBox>
            <template v-if="isReading">
                <SkeletonLines :count="3" label="Reading your repositories" />
            </template>
            <template v-else-if="isUnreadable">
                <p role="status" class="p-3 text-small text-text-3" data-repositories-unreadable>
                    GitHub did not answer. Search again to retry.
                </p>
            </template>
            <template v-else-if="repositories.length === 0">
                <p class="p-3 text-small text-text-3" data-no-repositories>No repository matches.</p>
            </template>
        </div>
        <template v-if="page?.hasNextPage && !isReading">
            <div><Button size="small" variant="bare" data-repositories-more @click="readMore">More</Button></div>
        </template>
    </Stack>
</template>
