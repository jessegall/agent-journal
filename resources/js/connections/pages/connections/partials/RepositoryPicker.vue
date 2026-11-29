<script setup lang="ts">
import type { IntegrationRepositoryData } from '@library/CoreTypes';
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

/**
 * Find a repository the chosen account can read, as you type: the window asks the journal for the account's matches
 * and lists them with a Private label, chosen by click or Enter. The address field stays for a paste.
 */
const props = defineProps<{ accountId: string; repositories: IntegrationRepositoryData[] }>();
const emit = defineEmits<{ choose: [address: string] }>();

const words = ref('');
const active = ref(0);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => [props.accountId, words.value] as const,
    ([accountId, typed]) => {
        clearTimeout(timer);
        active.value = 0;
        timer = setTimeout(() => {
            router.reload({
                only: ['data'],
                data: { repositoryAccount: accountId, repositorySearch: typed.trim() },
            });
        }, 250);
    },
);

function move(step: number): void {
    const count = props.repositories.length;
    if (count > 0) active.value = (active.value + step + count) % count;
}

function chooseActive(): void {
    const chosen = props.repositories[active.value];
    if (chosen) emit('choose', chosen.address);
}
</script>

<template>
    <div class="flex flex-col gap-1" data-repository-picker>
        <label class="flex flex-col gap-1 text-small text-text-2">
            Find a repository
            <input
                v-model="words"
                class="rounded-md border border-line bg-surface px-2 py-1 text-body text-text"
                type="search"
                role="combobox"
                aria-controls="repository-matches"
                :aria-expanded="repositories.length > 0"
                @keydown.down.prevent="move(1)"
                @keydown.up.prevent="move(-1)"
                @keydown.enter.prevent="chooseActive"
            />
        </label>
        <ul id="repository-matches" class="m-0 flex list-none flex-col p-0" role="listbox">
            <template v-for="(repository, index) in repositories" :key="repository.address">
                <li
                   
                   
                    role="option"
                    :aria-selected="index === active"
                    class="flex cursor-pointer items-center gap-2 rounded px-2 py-1"
                    :class="{ 'bg-surface-2': index === active }"
                    :data-repository="repository.path"
                    @click="emit('choose', repository.address)"
                >
                    <span class="text-body text-text">{{ repository.path }}</span>
                    <template v-if="repository.isPrivate">
                        <span class="text-small text-text-3">Private</span>
                    </template>
                </li>
            </template>
        </ul>
    </div>
</template>
