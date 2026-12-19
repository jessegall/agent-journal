<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { StepLineData } from "@generated/types/integrations";

/**
 * The mark before a step: a spinner while it runs, a tick once it is done, a cross when it failed and a dot before that.
 */

// ----------[ Setup ]----------

defineProps<{
    status: StepLineData["status"];
}>();
</script>

<template>
    <span class="grid size-4 flex-none place-items-center">
        <SwitchCase :value="status">
            <template #current>
                <Spinner />
            </template>
            <template #done>
                <Icon name="tick" :size="14" class="text-tone-good" />
            </template>
            <template #failed>
                <Icon name="close" :size="14" />
            </template>
            <template #default>
                <span class="size-1.5 rounded-full bg-current" />
            </template>
        </SwitchCase>
    </span>
</template>
