<script setup lang="ts">
import { computed } from "vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import Card from "@components/layout/Card.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import HintText from "@components/Text/HintText.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import ProgressMeter from "@components/feedback/ProgressMeter.vue";
import TerminalBlock from "@components/display/TerminalBlock.vue";
import Stack from "@components/layout/Stack.vue";
import type { RepositoryImportData } from "@generated/types/connections";

const props = defineProps<{ attempt: RepositoryImportData }>();

const isWaiting = computed(() => props.attempt.status === "waiting");
const isCloning = computed(() => props.attempt.status === "cloning");

const failures: Record<string, string> = {
    clone_failed: "Git could not finish cloning this repository.",
    clone_unavailable: "The journal could not finish the clone on this machine.",
    github_refused: "GitHub no longer gives this account access to the repository.",
    folder_not_bound: "The journal could not prepare a folder for the repository.",
};
</script>

<template>
    <Stack gap="wide" data-repository-import>
        <Card tone="plain" radius="field">
            <strong>{{ attempt.fullName }}</strong>
            <HintText>{{ attempt.folder }}</HintText>
        </Card>
        <SwitchCase :value="attempt.status">
            <template #failed>
                <EmptyState
                    title="Couldn’t add the repository"
                    icon="alert"
                    :text="failures[attempt.failure ?? ''] ?? failures.clone_unavailable"
                />
                <template v-if="attempt.failureOutput.length">
                    <TerminalBlock language="git">{{ attempt.failureOutput.join("\n") }}</TerminalBlock>
                </template>
            </template>
            <template #cancelled>
                <EmptyState title="Clone stopped" icon="stop" />
            </template>
            <template #cloned>
                <EmptyState title="Repository added" icon="tick" />
            </template>
            <template #default>
                <ol class="space-y-3">
                    <li>
                        <template v-if="isWaiting"><InlineLoading>Reaching the repository…</InlineLoading></template>
                        <template v-else>Reached the repository</template>
                    </li>
                    <li>
                        <template v-if="attempt.progress">
                            <p>Cloning the repository</p>
                            <ProgressMeter
                                label="Receiving files"
                                :completed="attempt.progress.percent"
                                :total="100"
                                :text="`${attempt.progress.percent}%`"
                            />
                            <HintText>Receiving files · {{ attempt.progress.received }}</HintText>
                        </template>
                        <template v-else-if="isCloning"
                            ><InlineLoading>Cloning the repository…</InlineLoading></template
                        >
                        <template v-else>Cloning the repository</template>
                    </li>
                    <li>Opening it as a project</li>
                </ol>
                <HintText>You can close this dialog and see the clone’s progress in Projects.</HintText>
            </template>
        </SwitchCase>
    </Stack>
</template>
