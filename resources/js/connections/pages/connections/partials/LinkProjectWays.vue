<script setup lang="ts">
import Button from "@library/Button";
import Icon from "@library/Icon";

/**
 * The ways to link a project, in one row: a GitHub repository, a folder chosen in the browser, or a command run in a
 * folder. A way that cannot work here stays clickable with a warning on its button, and says why once it is chosen.
 */
defineProps<{ way: "repository" | "folder" | "cli" | null; isLocalInstallation: boolean }>();
const emit = defineEmits<{ choose: [way: "repository" | "folder" | "cli"] }>();
</script>

<template>
    <div class="flex flex-col gap-2" data-link-project-ways>
        <p class="text-small text-text-3">From GitHub, or a folder on a computer.</p>
        <div class="flex flex-wrap gap-2" role="group" aria-label="How to link a project">
            <Button
                :variant="way === 'repository' ? 'primary' : 'bordered'"
                data-way-repository
                @click="emit('choose', 'repository')"
                ><Icon name="github" :size="16" />Choose a GitHub repo<Icon
                    name="warn"
                    :size="17"
                    bold
                    :class="way === 'repository' ? 'text-current' : 'text-blocking'"
                    data-way-warning
            /></Button>
            <Button :variant="way === 'folder' ? 'primary' : 'bordered'" data-way-folder @click="emit('choose', 'folder')"
                ><Icon name="folder" :size="16" />Choose a folder<template v-if="!isLocalInstallation"
                    ><Icon
                        name="warn"
                        :size="17"
                        bold
                        :class="way === 'folder' ? 'text-current' : 'text-blocking'"
                        data-way-warning /></template
            ></Button>
            <Button :variant="way === 'cli' ? 'primary' : 'bordered'" data-way-cli @click="emit('choose', 'cli')"
                ><Icon name="term" :size="16" />Connect using CLI</Button
            >
        </div>
        <template v-if="way === 'repository'">
            <p role="alert" class="text-small text-blocking" data-github-unavailable>
                GitHub is not connected to this journal, and no signed-in GitHub CLI was found on this machine, so its
                repositories cannot be listed yet. Use Connect using CLI to add a folder for now.
            </p>
        </template>
        <template v-if="way === 'folder' && !isLocalInstallation">
            <p role="alert" class="text-small text-blocking" data-folder-unavailable>
                This journal runs on a server, and the browser's folder chooser can only open the folders of your own
                computer. Use Connect using CLI and run its command on the server, in the folder you want to add.
            </p>
        </template>
    </div>
</template>
