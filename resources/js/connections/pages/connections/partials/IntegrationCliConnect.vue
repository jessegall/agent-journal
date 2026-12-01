<script setup lang="ts">
import { githubCli } from "@generated/routes/connections/integrations";
import Button from "@library/Button";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { ref } from "vue";

/**
 * GitHub's other way to connect: the GitHub CLI signed in on this machine gives its token, with no OAuth app and no
 * tunnel. It holds the whole of gh's sign-in, which disconnecting never signs out.
 */
const status = ref("");
const refusal = ref("");
const busy = ref(false);

function connect(): void {
    const requestId = newRequestId();
    busy.value = true;
    refusal.value = "";
    status.value = "Asking the GitHub CLI on this machine…";
    keyedPost(githubCli().url, {}, requestId, {
        onAccepted: () => {
            busy.value = false;
            status.value = "";
        },
        onRefused: (reason) => {
            busy.value = false;
            status.value = "";
            refusal.value = reason ?? "GitHub did not connect through the GitHub CLI.";
        },
        onUncertain: () => {
            busy.value = false;
            status.value = "The journal did not answer; press it again.";
        },
    });
}
</script>

<template>
    <div class="space-y-2 rounded-lg border border-line p-4" data-integration-cli>
        <p class="font-medium">Or use the GitHub CLI on this machine</p>
        <p class="text-text-2">
            The journal uses the GitHub CLI's sign-in on this machine, so no OAuth app or tunnel is needed. It can do
            whatever that sign-in can, and disconnecting leaves the CLI signed in.
        </p>
        <Button variant="bordered" size="small" :pending="busy" data-integration-cli-connect @click="connect"
            >Connect with the GitHub CLI</Button
        >
        <template v-if="status !== ''">
            <p class="text-small text-text-3" role="status">{{ status }}</p>
        </template>
        <template v-if="refusal !== ''">
            <p class="text-small text-danger" role="alert" data-integration-cli-refusal>{{ refusal }}</p>
        </template>
    </div>
</template>
