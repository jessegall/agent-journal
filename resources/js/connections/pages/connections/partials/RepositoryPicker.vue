<script setup lang="ts">
import type { IntegrationRepositoryData } from "@library/CoreTypes";
import ListBox from "@library/ListBox";
import MenuItem from "@library/MenuItem";
import SearchField from "@library/SearchField";
import { router } from "@inertiajs/vue3";
import { ref, useId, useTemplateRef, watch } from "vue";

/**
 * Find a repository the chosen account can read, as you type: the window asks the journal for the account's matches
 * and lists them with a Private label, chosen by click or Enter. The address field stays for a paste.
 */
const props = defineProps<{ accountId: string; repositories: IntegrationRepositoryData[] }>();
const emit = defineEmits<{ choose: [address: string] }>();

const words = ref("");
const activeId = ref<string | null>(null);
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const listId = `repository-matches-${useId()}`;
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => [props.accountId, words.value] as const,
    ([accountId, typed]) => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            router.reload({
                only: ["data"],
                data: { repositoryAccount: accountId, repositorySearch: typed.trim() },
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
        <div :id="listId">
            <ListBox ref="list" v-model:active-id="activeId" label="Repositories" size="bare">
                <template v-for="(repository, index) in repositories" :key="repository.address">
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
