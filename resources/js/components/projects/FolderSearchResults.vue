<script setup lang="ts">
import { ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Input from "@components/form/Input.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import ListItem from "@components/list/ListItem.vue";
import Stack from "@components/layout/Stack.vue";
import type { FolderSearchData } from "@generated/types/connections";

const props = defineProps<{ search: FolderSearchData }>();
const emit = defineEmits<{ confirm: [path: string]; narrow: [within: string]; cli: [] }>();
const selected = ref<string | null>(null);
const within = ref("");

watch(() => props.search.paths, (paths) => {
    selected.value = paths.length === 1 ? paths[0] : null;
    const parents = paths.map(path => path.split("/").slice(0, -1));
    const first = parents[0];
    if (first === undefined) {
        within.value = "";

        return;
    }

    const differs = first.findIndex((segment, index) => parents.some(parent => parent[index] !== segment));
    within.value = first.slice(0, differs === -1 ? first.length : differs).join("/");
}, { immediate: true });

function confirm(): void {
    if (selected.value !== null) emit("confirm", selected.value);
}
</script>

<template>
    <template v-if="search.status === 'searching'">
        <InlineLoading>Looking for {{ search.name }} on this machine…</InlineLoading>
    </template>
    <template v-else-if="search.status !== 'finished'">
        <EmptyState
            :title="search.status === 'not_started' ? 'The search did not start' : 'The search took too long'"
            icon="clock">
            <Button variant="primary" @click="emit('narrow', within)">Try again</Button>
        </EmptyState>
    </template>
    <template v-else>
        <Stack gap="tight" class="min-h-0 flex-1">
            <template v-if="search.paths.length">
                <p class="text-small text-text-3">Choose a folder on this machine.</p>
                <div class="min-h-0 flex-1 overflow-y-auto rounded-field border border-line">
                    <template v-for="path in search.paths" :key="path">
                        <ListItem :selected="selected === path" @click="selected = path">
                            <template #title>{{ path }}</template>
                        </ListItem>
                    </template>
                </div>
                <Button variant="primary" :disabled="selected === null" @click="confirm">Confirm folder</Button>
            </template>
            <template v-else>
                <p role="status">No folder named {{ search.name }} was found.</p>
            </template>
            <template v-if="search.failedRoots.length">
                <p role="status" class="text-small text-danger">
                    Couldn’t read {{ search.failedRoots.join(", ") }}. Check Docker’s file sharing.
                </p>
            </template>
            <template v-if="search.isTooBroad || search.paths.length === 0">
                <form class="flex items-end gap-2" @submit.prevent="emit('narrow', within)">
                    <Input v-model="within" aria-label="Search folder" placeholder="Search folder" />
                    <Button type="submit" variant="bordered">Narrow to a folder</Button>
                </form>
                <Button @click="emit('cli')">Connect using CLI</Button>
            </template>
        </Stack>
    </template>
</template>
