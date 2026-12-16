<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import FieldNote from "@components/form/FieldNote.vue";
import SearchField from "@components/form/SearchField.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import RepositoryList from "./RepositoryList.vue";
import type { GithubRepositoriesSetupPage, GithubSetupPage, RepositoryPickerData } from "@generated/types/integrations";
import { usePageError } from "@shared/usePageError";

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
            <RepositoryList :picker="picker" :listing="listing" @retry="retry" @pick="pick" />
        </SetupStepBody>
    </div>
</template>
