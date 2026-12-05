<script setup lang="ts">
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import Icon from "@components/icon/Icon.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import { sendPageAction } from "@shared/pageActions";
import { folderSearch } from "@generated/routes/connections/projects";
import type { FolderSearchData } from "@generated/types/connections";
import FolderSearchResults from "./FolderSearchResults.vue";

/**
 * Picks a folder of this machine: the browser's folder chooser gives the folder's name, the journal searches the
 * machine for it, and the owner confirms one of the paths found. The Add project dialog and the welcome setup share it.
 */
const props = defineProps<{ search: FolderSearchData | null }>();
const emit = defineEmits<{ confirm: [searchId: string, path: string]; notice: [text: string | null]; cli: [] }>();

defineExpose({ chooseFolder });

const searchName = ref("");
const previousSearch = ref<string | null>(null);

/** The browser's folder chooser, where the journal runs on this machine; it gives the folder's name alone. */
async function chooseFolder(): Promise<void> {
    if (!("showDirectoryPicker" in window)) {
        emit(
            "notice",
            "This browser cannot open a folder picker. Use Connect using CLI, or open the journal in a browser that can.",
        );

        return;
    }

    try {
        const chooser = window as unknown as {
            showDirectoryPicker: (options: { mode: "read" }) => Promise<{ name: string }>;
        };
        const folder = await chooser.showDirectoryPicker({ mode: "read" });
        searchName.value = folder.name;
        findFolder("");
    } catch (error) {
        emit("notice", chooserNotice(error));
    }
}

function findFolder(within: string): void {
    emit("notice", null);
    previousSearch.value = props.search?.id ?? null;
    sendPageAction(
        folderSearch(),
        { name: searchName.value, within },
        {
            only: ["folderSearch"],
            onError: (errors) => {
                searchName.value = "";
                emit("notice", Object.values(errors).join(" "));
            },
        },
    );
}

function confirmPath(path: string): void {
    if (props.search !== null) emit("confirm", props.search.id, path);
}

function chooserNotice(error: unknown): string | null {
    const isCancelled = error instanceof DOMException && error.name === "AbortError";

    return isCancelled ? null : "This browser could not open its folder chooser: use Connect using CLI instead.";
}
</script>

<template>
    <template v-if="search && searchName && search.name === searchName && search.id !== previousSearch">
        <FolderSearchResults :search="search" @confirm="confirmPath" @narrow="findFolder" @cli="emit('cli')" />
    </template>
    <template v-else-if="searchName">
        <InlineLoading>Looking for {{ searchName }} on this machine…</InlineLoading>
    </template>
    <template v-else-if="$slots.idle">
        <slot name="idle" :choose="chooseFolder" />
    </template>
    <template v-else>
        <CenteredState data-folder-chooser>
            <OutcomeMark tone="quiet"><Icon name="folder" :size="18" /></OutcomeMark>
            <h3 class="font-semibold">Choose the folder agents should work in</h3>
            <OutcomeText>The journal looks for the folder in the installation’s search folders.</OutcomeText>
            <Button variant="primary" data-open-folder-chooser @click="chooseFolder">Open folder chooser</Button>
        </CenteredState>
    </template>
</template>
