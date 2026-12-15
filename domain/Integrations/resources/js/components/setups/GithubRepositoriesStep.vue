<script setup lang="ts">
import { Deferred, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import FieldNote from "@components/form/FieldNote.vue";
import SearchField from "@components/form/SearchField.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import ChoiceList from "@components/list/ChoiceList.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { GithubRepositoriesSetupPage, GithubSetupPage, RepositoryPickerData } from "@generated/types/integrations";
import { usePageError } from "@shared/usePageError";
import RepositoriesFailure from "./RepositoriesFailure.vue";

/**
 * The repository picker, in the setup and in the add project dialog: the repositories the account reads, searched by
 * name; choosing one shows what it would clone.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<GithubSetupPage["layout"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    layout: StepLayout;
    picker: RepositoryPickerData;
    previewHref: string;
    listing?: GithubRepositoriesSetupPage["listing"];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const query = ref("");
let cancelSearch: (() => void) | null = null;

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
    cancelSearch?.();

    router.reload({
        only: ["listing"],
        data: { words },
        preserveUrl: true,
        preserveErrors: true,
        onCancelToken: (token) => (cancelSearch = token.cancel),
    });
}

function retry(): void {
    search(query.value);
}

function pick(repository: string): void {
    router.visit(props.previewHref, { data: { repository } });
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout">
            <SearchField
                v-model="query"
                :label="picker.searchLabel"
                :placeholder="picker.searchLabel"
                :search-delay="300"
                @search="search"
            />
            <template v-if="importError">
                <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
            </template>
            <Deferred data="listing">
                <template #fallback>
                    <LoadingText :text="picker.loadingText" />
                </template>
                <SwitchCase :value="outcome">
                    <template #failure>
                        <RepositoriesFailure
                            :text="listing?.failure ?? ''"
                            :try-again-label="picker.tryAgainLabel"
                            @retry="retry"
                        />
                    </template>
                    <template #noMatch>
                        <p class="text-small text-text-3">{{ picker.noMatchText }}</p>
                    </template>
                    <template #repositories>
                        <ChoiceList :choices="choices" @choose="pick" />
                    </template>
                </SwitchCase>
            </Deferred>
        </SetupStepBody>
    </div>
</template>
