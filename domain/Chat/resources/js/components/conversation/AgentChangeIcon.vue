<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { AgentChangeData } from "@generated/types/chat";

/** Shows the state of an agent change beside its label. */

// ----------[ Setup ]----------

defineProps<{
    state: AgentChangeData["state"];
}>();
</script>

<template>
    <SwitchCase :value="state">
        <template #queued>
            <span class="size-2.75 flex-none rounded-full border-[1.5px] border-current/45" aria-hidden="true"></span>
        </template>
        <template #starting>
            <Spinner class="text-text-2" />
        </template>
        <template #ready>
            <Icon name="tick" :size="12" class="text-tone-good" />
        </template>
        <template #default>
            <Icon name="close" :size="11" />
        </template>
    </SwitchCase>
</template>
