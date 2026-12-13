<script setup lang="ts">
import { Deferred, router } from "@inertiajs/vue3";
import { ref } from "vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import FieldNote from "@components/form/FieldNote.vue";
import SearchField from "@components/form/SearchField.vue";
import ChoiceList from "@components/list/ChoiceList.vue";
import { usePageError } from "@shared/usePageError";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { GithubRepositoriesSetupPage, GithubRepositoryData } from "@generated/types/integrations";

/**
 * The repository picker: the repositories the account reads, searched by name; choosing one starts its import.
 */
const props = defineProps<
    Required<Omit<GithubRepositoriesSetupPage, "listing">> & Pick<GithubRepositoriesSetupPage, "listing">
>();
const query = ref("");
const importError = usePageError("repository");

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
            <template v-if="importError !== undefined">
                <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
            </template>
            <Deferred data="listing">
                <template #fallback>
                    <LoadingText :text="loadingText" />
                </template>
                <template v-if="listing !== undefined && listing.failure !== null">
                    <div class="flex flex-col gap-2">
                        <NoteBox tone="danger" role="alert">{{ listing.failure }}</NoteBox>
                        <SecondaryButton size="small" class="self-start" @click="retry">
                            {{ tryAgainLabel }}
                        </SecondaryButton>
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
