<script setup lang="ts">
import { Deferred, router, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import Spinner from "@components/feedback/Spinner.vue";
import SearchField from "@components/form/SearchField.vue";
import ChoiceList from "@components/list/ChoiceList.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { GithubRepositoriesSetupPage, GithubRepositoryData } from "@generated/types/integrations";

/**
 * The repository picker: the repositories the account reads, searched by name; choosing one starts its import.
 */
const props = defineProps<
    Required<Omit<GithubRepositoriesSetupPage, "listing">> & Pick<GithubRepositoriesSetupPage, "listing">
>();
const page = usePage();
const query = ref("");
const importError = computed(() => (page.props.errors as Record<string, string> | undefined)?.repository ?? null);

function search(words: string): void {
    router.reload({ only: ["listing"], data: { words }, preserveUrl: true, preserveErrors: true });
}

function retry(): void {
    search(query.value);
}

function choicesOf(repositories: GithubRepositoryData[]): { key: string; title: string; line: string }[] {
    return repositories.map((repository) => ({
        key: repository.fullName,
        title: repository.fullName,
        line: repository.line,
    }));
}

function pick(repository: string): void {
    router.post(props.importHref, { repository }, { preserveState: true });
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <div class="flex flex-col gap-3" data-github-repositories>
            <SearchField
                v-model="query"
                :label="searchLabel"
                :placeholder="searchLabel"
                :search-delay="300"
                @search="search"
            />
            <template v-if="importError !== null">
                <NoteBox tone="danger" role="alert">{{ importError }}</NoteBox>
            </template>
            <Deferred data="listing">
                <template #fallback>
                    <p class="flex items-center gap-2 text-small text-text-3"><Spinner />{{ loadingText }}</p>
                </template>
                <template v-if="listing !== undefined && listing.failure !== null">
                    <div class="flex flex-col gap-2">
                        <NoteBox tone="danger" role="alert">{{ listing.failure }}</NoteBox>
                        <Button variant="bordered" size="sm" class="self-start" @click="retry">{{
                            tryAgainLabel
                        }}</Button>
                    </div>
                </template>
                <template v-else-if="listing !== undefined && listing.repositories.length === 0">
                    <p class="text-small text-text-3">{{ noMatchText }}</p>
                </template>
                <template v-else-if="listing !== undefined">
                    <ChoiceList :choices="choicesOf(listing.repositories)" @choose="pick" />
                </template>
            </Deferred>
        </div>
    </SetupStepPageLayout>
</template>
