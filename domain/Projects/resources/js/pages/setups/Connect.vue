<script setup lang="ts">
import { computed } from "vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import CodeCards from "../../components/CodeCards.vue";
import type { ConnectProjectSetupPage } from "@generated/types/projects";

/**
 * Where is your code: a card per way to connect a project. A way with its own step goes there; an empty project is made
 * at once, and the setup goes on.
 */

// ----------[ Setup ]----------

const props = defineProps<ConnectProjectSetupPage>();

// ----------[ Computed ]----------

const shownLayout = computed(() => ({ ...props.layout, options: [] }));
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="shownLayout">
        <CodeCards
            :options="layout.options"
            :label="layout.title"
            :create-href="createHref"
            :created-step="createdStep"
            :empty-project-name="emptyProjectName"
        />
        <p class="m-0 text-small text-text-3">{{ otherAddressNote }}</p>
    </SetupStepPageLayout>
</template>
