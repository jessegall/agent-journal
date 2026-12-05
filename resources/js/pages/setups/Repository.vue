<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import GithubWay from "@components/projects/GithubWay.vue";
import { repository as cloneRepository } from "@/routes/setups";
import type { RepositoryData } from "@generated/types/connections";
import type { RepositoryPage } from "@generated/types/setups";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import { chooseSetupStep } from "@components/setups/setupChoice";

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
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout">
        <div class="flex w-full flex-col" :class="{ 'h-[38vh]': githubAccount.isConnected }" data-setup-repository>
            <GithubWay v-model="picked" :account="githubAccount" @cli="chooseSetupStep(cursor, commandChoice)">
                <template #heading />
            </GithubWay>
        </div>
        <template v-if="notice !== null">
            <p role="status" class="m-0 text-small text-text-3" data-setup-notice>{{ notice }}</p>
        </template>
        <template v-if="githubAccount.isConnected" #actions>
            <Button variant="primary" :disabled="picked === null" data-setup-clone @click="clonePicked">{{
                cloneLabel
            }}</Button>
        </template>
    </SetupStepPageLayout>
</template>
