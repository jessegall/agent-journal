<script setup lang="ts">
import type { SetupStepLayoutData } from "@generated/types/core";
import { computed } from "vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import LocalChatStart from "../LocalChatStart.vue";
import type { LocalChatStartData } from "@generated/types/projects";

/**
 * The add project dialog's terminal step: the command to paste, then, once the folder is linked, the wait for its chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    startSection: LocalChatStartData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const shownLayout = computed(() => {
    const linked = props.startSection.linked;

    return linked ? { ...props.layout, title: linked.title, line: "" } : props.layout;
});
</script>

<template>
    <PageActionHost>
        <SetupStepBody :layout="shownLayout">
            <LocalChatStart :section="startSection" line="" starts-anew />
        </SetupStepBody>
    </PageActionHost>
</template>
