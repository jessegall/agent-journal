<script setup lang="ts">
import type { SetupStepLayoutData } from "@generated/types/core";
import { useForm, usePage } from "@inertiajs/vue3";
import { goToStep } from "@shared/nextStep";
import { onMounted, ref, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import Spinner from "@components/feedback/Spinner.vue";
import FieldNote from "@components/form/FieldNote.vue";
import SearchField from "@components/form/SearchField.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import RepositoryList from "./RepositoryList.vue";
import type {
    GithubRepositoriesSetupPage,
    RepositoryCheckData,
    RepositoryPickData,
    RepositoryPickerData,
} from "@generated/types/integrations";
import { useAskOnceListening } from "@shared/liveListening";
import { useDialog } from "@shared/useDialog";
import { useHostValues } from "@shared/useHostValues";
import { usePageError } from "@shared/usePageError";
import { useSearchReload } from "@shared/useSearchReload";

/**
 * The repository picker, in the setup and in the add project dialog: the repositories the account reads, searched by
 * name. A press on one checks access to it and goes on, or says why it was refused.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    picker: RepositoryPickerData;
    picking: RepositoryPickData;
    check: RepositoryCheckData;
    listing?: GithubRepositoriesSetupPage["listing"];
    asked?: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const query = ref("");
const picked = ref("");
const posting = useForm({ repository: "", next: "" });

// ----------[ Composables ]----------

const host = useHostValues();
const page = usePage();
const importError = usePageError("repository");
const { search, isSearching } = useSearchReload("listing");
useAskOnceListening(() => props.listing?.isPending === true, retry);

// ----------[ Watchers ]----------

watch(
    () => (picked.value && props.check.repository === picked.value ? props.check.status : null),
    (status) => {
        if (status !== "passed") return;
        if (props.check.nextStep.href) useDialog().close();

        goToStep(props.check.nextStep);
    },
);

// ----------[ Lifecycle ]----------

onMounted(retry);
onMounted(() => {
    if (props.asked) pick(props.asked);
});

// ----------[ Methods ]----------

function retry(): void {
    search(query.value);
}

function pick(repository: string): void {
    picked.value = "";
    posting.repository = repository;
    posting.next = page.url;
    posting.post(props.picking.href, {
        only: ["errors"],
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => readCheck(repository),
    });
}

function readCheck(repository: string): void {
    host.reload({
        only: ["check"],
        preserveUrl: true,
        preserveErrors: true,
        onSuccess: () => (picked.value = repository),
    });
}

function useToken(): void {
    goToStep(props.picking.tokenStep);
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
        <template v-if="picked && check.status === 'checking'">
            <p class="m-0 flex items-center gap-2 text-small text-text-3" data-checking-access>
                <Spinner />
                {{ picking.checkingLabel }}
            </p>
        </template>
        <template v-if="picked && check.status === 'refused'">
            <div class="flex flex-col items-start gap-3" data-access-refused>
                <NoteBox tone="danger" role="alert">{{ check.failure }}</NoteBox>
                <SecondaryButton @click="useToken">{{ picking.tokenLabel }}</SecondaryButton>
            </div>
        </template>
    </SetupStepBody>
</template>
