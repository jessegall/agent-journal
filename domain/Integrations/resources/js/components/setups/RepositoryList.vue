<script setup lang="ts">
import { Deferred } from "@inertiajs/vue3";
import LoadingText from "@components/feedback/LoadingText.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { computed } from "vue";
import RepositoriesFailure from "./RepositoriesFailure.vue";
import ChoiceList from "@components/list/ChoiceList.vue";
import type { RepositoryPickerData, GithubRepositoriesSetupPage } from "@generated/types/integrations";

/**
 * The repositories of the connected account to choose from, in a place of one fixed height that scrolls, or why none show;
 * shimmering rows stand in their place while a search is on its way.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    picker: RepositoryPickerData;
    listing?: GithubRepositoriesSetupPage["listing"];
    isSearching?: boolean;
}>();

const emit = defineEmits<{
    retry: [];
    pick: [repository: string];
}>();

// ----------[ Computed ]----------

const choices = computed(() =>
    (props.listing?.repositories ?? []).map((repository) => ({
        key: repository.fullName,
        title: repository.fullName,
        line: repository.line,
        icon: repository.icon,
    })),
);

const outcome = computed(() => {
    if (props.isSearching) return "repositories";
    if (props.listing === undefined) return "none";
    if (props.listing.failure !== null) return "failure";

    return props.listing.repositories.length === 0 ? "noMatch" : "repositories";
});
</script>

<template>
    <div class="h-80" data-repository-area>
        <Deferred data="listing">
            <template #fallback>
                <LoadingText :text="picker.loadingText" />
            </template>
            <SwitchCase :value="outcome">
                <template #failure>
                    <RepositoriesFailure
                        :text="listing?.failure ?? ''"
                        :try-again-label="picker.tryAgainLabel"
                        @retry="emit('retry')"
                    />
                </template>
                <template #noMatch>
                    <p class="text-small text-text-3">{{ picker.noMatchText }}</p>
                </template>
                <template #repositories>
                    <ChoiceList
                        :choices="choices"
                        is-filling
                        :is-loading="isSearching"
                        @choose="emit('pick', $event)"
                    />
                </template>
            </SwitchCase>
        </Deferred>
    </div>
</template>
