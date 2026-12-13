<script setup lang="ts">
import { Deferred, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import FieldNote from "@components/form/FieldNote.vue";
import SearchField from "@components/form/SearchField.vue";
import ChoiceList from "@components/list/ChoiceList.vue";
import { usePageError } from "@shared/usePageError";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import RepositoriesFailure from "./partials/RepositoriesFailure.vue";
import type { GithubRepositoriesSetupPage } from "@generated/types/integrations";

/**
 * The repository picker: the repositories the account reads, searched by name; choosing one starts its import.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Required<Omit<GithubRepositoriesSetupPage, "listing">> & Pick<GithubRepositoriesSetupPage, "listing">
>();

// ----------[ State ]----------

const query = ref("");

// ----------[ Composables ]----------

const importError = usePageError("repository");

// ----------[ Computed ]----------

const outcome = computed(() => {
    if (props.listing === undefined) return "none";
    if (props.listing.failure !== null) return "failure";

    return props.listing.repositories.length === 0 ? "noMatch" : "repositories";
});

const choices = computed(() =>
    (props.listing?.repositories ?? []).map((repository) => ({
        key: repository.fullName,
        title: repository.fullName,
        line: repository.line,
    })),
);

// ----------[ Methods ]----------

function search(words: string): void {
    router.reload({ only: ["listing"], data: { words }, preserveUrl: true, preserveErrors: true });
}

function retry(): void {
    search(query.value);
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
            <template v-if="importError">
                <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
            </template>
            <Deferred data="listing">
                <template #fallback>
                    <LoadingText :text="loadingText" />
                </template>
                <SwitchCase :value="outcome">
                    <template #failure>
                        <RepositoriesFailure
                            :text="listing?.failure ?? ''"
                            :try-again-label="tryAgainLabel"
                            @retry="retry"
                        />
                    </template>
                    <template #noMatch>
                        <p class="text-small text-text-3">{{ noMatchText }}</p>
                    </template>
                    <template #repositories>
                        <ChoiceList :choices="choices" @choose="pick" />
                    </template>
                </SwitchCase>
            </Deferred>
        </div>
    </SetupStepPageLayout>
</template>
