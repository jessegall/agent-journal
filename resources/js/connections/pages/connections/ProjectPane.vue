<script setup lang="ts">
import Button from '@library/Button';
import { Link } from '@inertiajs/vue3';
import type { ProjectPaneData } from '@generated/types/connections';
import SwitchCase from '@library/SwitchCase';
import { useFileOpener } from '@library/fileOpener';
import { useWindowReload } from '@library/useWindowQuery';
import { projects } from '@generated/routes/connections';
import { useAppContext } from '@library/appContext';
import { usePendingPoll } from '../../usePendingPoll';

const props = defineProps<ProjectPaneData>();
const openFile = useFileOpener();
const reload = useWindowReload();
const { viewer } = useAppContext();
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
                    <template v-for="entry in items" :key="entry.path">
                      <li class="py-2">
                        <template v-if="entry.isFolder">
                          <span class="break-all">{{ entry.name }}/</span>
                        </template>
                        <template v-else>
                          <Button variant="bare" class="break-all text-left hover:underline" @click="openFile(entry.path)">
                            {{ entry.name }}
                        </Button>
                        </template>
                    </li>
                    </template>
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
        <div class="mt-2 flex flex-wrap gap-3 text-xs font-medium">
            <Link :href="fullUrl" class="underline">Open project</Link>
            <template v-if="viewer.type === 'owner' && projectId !== null">
              <Link
                :href="projects.url({ query: { shown: projectId } })"
                class="underline"
                data-project-agents
            >Manage agents</Link>
            </template>
        </div>
    </div>
</template>
