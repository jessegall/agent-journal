<script setup lang="ts">
import type { RepositorySearchData } from "@library/CoreTypes";
import ListBox from "@library/ListBox";
import MenuItem from "@library/MenuItem";
import SearchField from "@library/SearchField";
import { router } from "@inertiajs/vue3";
import { computed, ref, useId, useTemplateRef, watch } from "vue";

/**
 * Find a repository the chosen account can read, as you type: the window asks the journal for the account's matches
 * and lists them with a Private label, chosen by click or Enter, or says why the search failed or that it found none.
 * The address field stays for a paste.
 */
const props = defineProps<{ accountId: string; search: RepositorySearchData }>();
const emit = defineEmits<{ choose: [address: string] }>();

const words = ref("");
const isSearching = ref(false);
// A finished search for typed words that found nothing says so, instead of an empty list.
const hasFoundNone = computed(() => !isSearching.value && words.value.trim() !== "" && props.search.matches.length === 0);
const activeId = ref<string | null>(null);
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const listId = `repository-matches-${useId()}`;
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => [props.accountId, words.value] as const,
    ([accountId, typed]) => {
        clearTimeout(timer);
        isSearching.value = true;
        timer = setTimeout(() => {
            router.reload({
                only: ["connections"],
                data: { repositoryAccount: accountId, repositorySearch: typed.trim() },
                onFinish: () => (isSearching.value = false),
            });
        }, 250);
    },
);

function idOf(index: number): string {
    return `${listId}-${index}`;
}

function press(key: string): void {
    list.value?.controlKeys(new KeyboardEvent("keydown", { key, cancelable: true }));
}
</script>

<template>
    <div class="flex flex-col gap-1" data-repository-picker>
        <SearchField
            v-model="words"
            label="Find a repository"
            placeholder="Find a repository"
            :controls="listId"
            :active-descendant="activeId ?? undefined"
            @move="press($event === 1 ? 'ArrowDown' : 'ArrowUp')"
            @run="press('Enter')"
        />
        <template v-if="search.failure !== null">
            <p class="text-small text-danger" role="alert" data-repository-search-failure>{{ search.failure }}</p>
        </template>
        <template v-else-if="hasFoundNone">
            <p class="text-small text-text-3" data-repository-none>No repository of this account matches.</p>
        </template>
        <div :id="listId">
            <ListBox ref="list" v-model:active-id="activeId" label="Repositories" size="bare">
                <template v-for="(repository, index) in search.matches" :key="repository.address">
                    <MenuItem
                        option
                        :id="idOf(index)"
                        :data-repository="repository.path"
                        @click="emit('choose', repository.address)"
                    >
                        {{ repository.path }}
                        <template v-if="repository.isPrivate" #trailing>
                            <span class="text-small text-text-3">Private</span>
                        </template>
                    </MenuItem>
                </template>
            </ListBox>
        </div>
    </div>
</template>
