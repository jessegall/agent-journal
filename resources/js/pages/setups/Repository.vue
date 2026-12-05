<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import GithubWay from "@components/projects/GithubWay.vue";
import { choose, repository as cloneRepository } from "@/routes/setups";
import type { RepositoryData } from "@generated/types/connections";
import type { RepositoryPage } from "@generated/types/setups";
import SetupStep from "@components/setups/SetupStep.vue";

/**
 * The step that starts a project from a GitHub repository, with the same GitHub picker as Add project.
 */
const props = defineProps<RepositoryPage>();

const picked = ref<RepositoryData | null>(null);
const notice = ref<string | null>(null);

function clonePicked(): void {
    if (picked.value === null) return;

    const data = { revision: props.cursor.revision, repositoryId: picked.value.id, fullName: picked.value.fullName };
    router.post(cloneRepository(props.cursor.runId).url, data, {
        onError: (errors) => (notice.value = Object.values(errors).join(" ")),
    });
}

function chooseStep(choice: string): void {
    router.post(choose({ run: props.cursor.runId, choice }).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStep :cursor="cursor" :title="title" :line="line">
        <div class="flex max-h-[50vh] w-full flex-col text-left" data-setup-repository>
            <GithubWay v-model="picked" :account="githubAccount" @cli="chooseStep(commandChoice)" />
        </div>
        <template v-if="notice !== null">
            <p role="status" class="text-small text-text-3" data-setup-notice>{{ notice }}</p>
        </template>
        <template v-if="githubAccount.isConnected">
            <Button variant="primary" :disabled="picked === null" data-setup-clone @click="clonePicked">{{
                cloneLabel
            }}</Button>
        </template>
        <Button variant="ghost" size="sm" data-setup-back @click="chooseStep(backChoice)">{{ backLabel }}</Button>
    </SetupStep>
</template>
