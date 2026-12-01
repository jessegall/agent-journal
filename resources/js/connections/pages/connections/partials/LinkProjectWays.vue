<script setup lang="ts">
import { computed, ref } from "vue";
import Button from "@library/Button";

/**
 * The ways to link a project: clone a Git repository (a public address needs no account or tunnel), choose its folder
 * here, or run the line in a terminal; the folder and terminal wait for an install line, and say what they wait on. A
 * chosen folder gives its name.
 */
const props = defineProps<{ canIssueLine: boolean; lineHolds: string[] }>();

type Way = "repository" | "folder" | "terminal";

const way = ref<Way>(props.canIssueLine ? "terminal" : "repository");
const pickedFolder = ref("");
const notice = ref<string | null>(null);
const canPickFolders = computed(() => typeof window !== "undefined" && "showDirectoryPicker" in window);

function clearNotice(): void {
    notice.value = null;
}

async function chooseFolder(): Promise<void> {
    clearNotice();

    try {
        const picker = (
            window as unknown as { showDirectoryPicker: (options: { mode: "read" }) => Promise<{ name: string }> }
        ).showDirectoryPicker;
        const folder = await picker({ mode: "read" });
        pickedFolder.value = folder.name;
        way.value = "folder";
    } catch (error) {
        if (error instanceof DOMException && error.name === "AbortError") {
            notice.value = "No folder was chosen, so no line was made.";

            return;
        }

        notice.value = "This browser could not open the folder picker: use the terminal instead.";
    }
}
</script>

<template>
    <div class="flex flex-col gap-3" data-link-project-ways>
        <div class="flex flex-wrap gap-2" role="group" aria-label="How to link a project">
            <Button
                :variant="way === 'repository' ? 'primary' : 'bordered'"
                data-way-repository
                @click="way = 'repository'"
                >Clone a repository</Button
            >
            <template v-if="canPickFolders">
                <Button
                    :disabled="!canIssueLine"
                    :variant="way === 'folder' ? 'primary' : 'bordered'"
                    data-way-folder
                    @click="chooseFolder"
                    >Choose a folder</Button
                >
            </template>
            <Button
                :disabled="!canIssueLine"
                :variant="way === 'terminal' ? 'primary' : 'bordered'"
                data-way-terminal
                @click="way = 'terminal'"
                >Use the terminal</Button
            >
        </div>
        <template v-for="hold in lineHolds" :key="hold">
            <p class="text-small text-muted-foreground" data-line-hold>The folder and the terminal wait: {{ hold }}</p>
        </template>
        <template v-if="notice !== null">
            <p class="text-small text-muted-foreground" role="status" data-folder-notice>{{ notice }}</p>
        </template>
        <template v-if="way === 'repository'">
            <slot name="repository" />
        </template>
        <template v-if="way === 'folder'">
            <p class="text-small" data-picked-folder>
                Open a terminal in <b>{{ pickedFolder }}</b> and run this line.
                <Button size="small" variant="ghost" data-choose-another @click="chooseFolder">Choose another</Button>
            </p>
            <slot name="line" :clearNotice="clearNotice" />
        </template>
        <template v-if="way === 'terminal'">
            <p class="text-small">Open a terminal in the project's folder and run this line.</p>
            <slot name="line" :clearNotice="clearNotice" />
        </template>
    </div>
</template>
