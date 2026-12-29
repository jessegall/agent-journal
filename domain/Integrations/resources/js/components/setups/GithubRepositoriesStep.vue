<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { goToStep } from "@shared/nextStep";
import { onMounted, ref } from "vue";
import FieldNote from "@components/form/FieldNote.vue";
import SearchField from "@components/form/SearchField.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import RepositoryList from "./RepositoryList.vue";
import type { GithubRepositoriesSetupPage, RepositoryPickerData } from "@generated/types/integrations";
import { useAskOnceListening } from "@shared/liveListening";
import { usePageError } from "@shared/usePageError";
import { useSearchReload } from "@shared/useSearchReload";

/**
 * The repository picker, in the setup and in the add project dialog: the repositories the account reads, searched by
 * name; choosing one shows what it would clone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    picker: RepositoryPickerData;
    previewStep: NextStepData;
    listing?: GithubRepositoriesSetupPage["listing"];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const query = ref("");

// ----------[ Composables ]----------

const importError = usePageError("repository");
const { search, isSearching } = useSearchReload("listing");
useAskOnceListening(() => props.listing?.isPending === true, retry);

// ----------[ Lifecycle ]----------

onMounted(retry);

// ----------[ Methods ]----------

function retry(): void {
    search(query.value);
}

function pick(repository: string): void {
    goToStep(props.previewStep, { repository });
}
</script>

<template>
    <SetupStepBody :layout="layout">
        <SearchField
            v-model="query"
            inset
            :label="picker.searchLabel"
            :placeholder="picker.searchLabel"
            :search-delay="300"
            @search="search"
        />
        <template v-if="importError">
            <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
        </template>
        <RepositoryList :picker="picker" :listing="listing" :is-searching="isSearching" @retry="retry" @pick="pick" />
        <template v-if="listing?.note">
            <FieldNote tone="hint">{{ listing.note }}</FieldNote>
        </template>
    </SetupStepBody>
</template>
