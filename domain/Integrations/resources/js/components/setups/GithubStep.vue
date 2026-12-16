<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import type { GithubSetupPage } from "@generated/types/integrations";

/**
 * The step that chooses how to connect to GitHub, in the setup and in the add project dialog: the command for the
 * GitHub CLI, or a personal access token.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<GithubSetupPage["layout"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    layout: StepLayout;
    commandHref: string;
    commandStepHref: string;
    tokenHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Methods ]----------

function choose(option: { choice: string }): void {
    if (option.choice === "command") {
        useForm({ next: props.commandStepHref }).post(props.commandHref);

        return;
    }

    router.visit(props.tokenHref);
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" @option="choose" />
    </div>
</template>
