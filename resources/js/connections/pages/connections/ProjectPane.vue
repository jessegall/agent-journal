<script setup lang="ts">
import Button from '@library/Button';
import { Link } from '@inertiajs/vue3';
import type { ProjectPaneData } from '@generated/types/connections';
import SwitchCase from '@library/SwitchCase';
import { useFileOpener } from '@library/fileOpener';
import { useWindowReload } from '@library/useWindowQuery';
import { usePendingPoll } from '../../usePendingPoll';

const props = defineProps<ProjectPaneData>();
const openFile = useFileOpener();
const reload = useWindowReload();
const { isAbandoned, retry } = usePendingPoll(
    () => props.items,
    () => props.status === 'pending',
    () => reload({}),
);
</script>

<template>
    <div class="min-w-0 p-3 text-sm">
        <SwitchCase :value="isAbandoned ? 'failed' : status">
            <template #ready>
                <ul class="divide-y divide-border">
                    <li v-for="entry in items" :key="entry.path" class="py-2">
                        <span v-if="entry.isFolder" class="break-all">{{ entry.name }}/</span>
                        <Button variant="bare" v-else class="break-all text-left hover:underline" @click="openFile(entry.path)">
                            {{ entry.name }}
                        </Button>
                    </li>
                </ul>
            </template>
            <template #none>
                <Link :href="connectUrl" class="underline">Link a local project</Link>
            </template>
            <template #pending>
                <p>Reading the project's files…</p>
            </template>
            <template #default>
                <Button variant="bare" class="underline" @click="retry">Retry project read</Button>
            </template>
        </SwitchCase>
        <Link :href="fullUrl" class="mt-2 inline-flex text-xs font-medium underline">Open project</Link>
    </div>
</template>
