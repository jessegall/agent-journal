<script setup lang="ts">
import { computed } from 'vue';
import type { FileWindowData } from '@generated/types/connections';
import CodeView from '@library/CodeView';
import RowSkeleton from '@library/RowSkeleton';
import SwitchCase from '@library/SwitchCase';
import { useWindowReload } from '@library/useWindowQuery';
import FileLines from './partials/FileLines.vue';
import { usePendingPoll } from '../../usePendingPoll';

/**
 * One file of the connected project as its lines, with a gutter and theme menu. It waits for the host, offers Retry
 * after a failed read, says so for a too large file, and takes comments once a version is kept; the page's layout
 * draws a file that cannot be shown and a Markdown file.
 */
const props = defineProps<FileWindowData>();
// A new object per answer, so the pending poll sees every answer, also two that are alike.
const data = computed(() => ({ ...props }));

const reload = useWindowReload();

function ask(): void {
    reload({ path: data.value.path }, { onNetworkError: () => true, onHttpException: () => true });
}

const { isAbandoned, retry } = usePendingPoll(
    () => data.value,
    () => data.value.status === 'pending',
    ask,
);

/**
 * What the part shows: the reading placeholder while the host has not answered, else the file's lines (a read that
 * failed or gave up shows them with Retry).
 */
const shown = computed(() => (data.value.status === 'pending' && !isAbandoned.value ? 'reading' : 'lines'));
</script>

<template>
    <section :aria-label="data.name || 'File'" class="flex h-full min-h-0 flex-col">
        <SwitchCase :value="shown">
            <template #reading>
                <RowSkeleton :label="`Reading ${data.name}`" :rows="8" />
            </template>
            <template #default>
                <template v-if="data.status === 'too_large'">
                    <p role="status" class="border-b border-border px-3 py-1.5 text-small text-text-3">
                        {{ data.name }} is too large to show whole; this is its start.
                    </p>
                </template>
                <CodeView
                    :name="data.name"
                    :lines="data.lines"
                    :is-markdown="false"
                    :state="data.status === 'failed' || isAbandoned ? 'failed' : 'ready'"
                    @retry="retry"
                >
                    <template
                        v-if="
                            data.commentTarget !== null &&
                            data.digest !== null &&
                            data.commentAddress !== null &&
                            data.messageAddress !== null
                        "
                        #lines
                    >
                        <FileLines
                            :target="data.commentTarget"
                            :version="data.digest"
                            :path="data.path"
                            :lines="data.lines"
                            :threads="data.threads"
                            :recipient-id="data.recipientId"
                            :recipient-name="data.recipientName"
                            :comment-address="data.commentAddress"
                            :message-address="data.messageAddress"
                        />
                    </template>
                </CodeView>
            </template>
        </SwitchCase>
    </section>
</template>
