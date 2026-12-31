<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import LocalChatStart from "../../components/LocalChatStart.vue";
import type { TerminalSetupPage } from "@generated/types/projects";

/**
 * The setup's terminal step: the command to paste, then, once the folder is linked, the wait for its chat.
 */

// ----------[ Setup ]----------

const props = defineProps<TerminalSetupPage>();

// ----------[ Computed ]----------

const shownLayout = computed(() => {
    const linked = props.startSection.linked;

    return linked ? { ...props.layout, title: linked.title, line: "" } : props.layout;
});

// ----------[ Methods ]----------

function goBack(): void {
    router.delete(props.cancelHref, { onSuccess: () => router.visit(props.backHref) });
}
</script>

<template>
    <PageActionHost>
        <SetupStepPageLayout :header="header" :layout="shownLayout">
            <LocalChatStart :section="startSection" line="" />
            <template v-if="!startSection.linked">
                <GhostButton class="self-start" size="small" data-setup-back @click="goBack">
                    <Icon name="back" :size="14" />
                    {{ backLabel }}
                </GhostButton>
            </template>
        </SetupStepPageLayout>
    </PageActionHost>
</template>
