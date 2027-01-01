<script setup lang="ts">
import TextPiece from "@components/display/TextPiece.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import type { AgentChangesData, OpenedFileChangeData } from "@/generated/types/core";

/**
 * One agent whose files would change after publishing, with each file's path, change and size. A file opens to show the
 * lines that change.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agent: AgentChangesData;
    openedKey?: string;
    openedFile?: OpenedFileChangeData;
}>();

const emit = defineEmits<{
    toggle: [key: string];
}>();

// ----------[ Methods ]----------

function linesOf(key: string): string | undefined {
    const { openedFile, agent } = props;

    return openedFile?.actorId === agent.actorId && openedFile.key === key ? openedFile.lines : undefined;
}
</script>

<template>
    <section class="space-y-2" data-agent-changes>
        <header class="flex items-center gap-3 text-small">
            <h3 class="font-medium text-text" v-text="agent.name" />
            <template v-if="agent.note">
                <span class="text-text-3" data-agent-note>{{ agent.note }}</span>
            </template>
        </header>
        <template v-if="agent.failure">
            <p class="flex items-center gap-3 text-small text-danger" data-delivery-failure>
                <span class="flex-1">{{ agent.failure }}</span>
                <template v-if="agent.retry">
                    <PageActionButton :action="agent.retry" />
                </template>
            </p>
        </template>
        <ul class="space-y-2">
            <template v-for="file in agent.files" :key="file.key">
                <TextPiece
                    :label="file.path"
                    :notes="[file.change, file.size]"
                    :text="linesOf(file.key)"
                    :is-open="openedKey === file.key"
                    is-folding
                    is-mono
                    data-file-change
                    @toggle="emit('toggle', file.key)"
                />
            </template>
        </ul>
    </section>
</template>
