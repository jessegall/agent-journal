<script setup lang="ts">
import type { TerminalSelectorData } from "@generated/types/chat";
import { useTerminalScrollScope } from "../../composables/useChatScrollScopes";
import TerminalPositionedOutput from "./TerminalPositionedOutput.vue";

const props = defineProps<{ selector: TerminalSelectorData; dock: boolean; placement: string; running?: boolean }>();
const { scope, renew } = useTerminalScrollScope(() => props.selector);
</script>

<template>
    <TerminalPositionedOutput v-if="scope" :key="scope.output" :scope="scope" :dock="dock" :running="running" :placement="placement" @expired="renew">
        <template #default="{ lines }"><slot :lines="lines" /></template>
    </TerminalPositionedOutput>
    <p v-else class="text-small text-term-dim">Reading the output…</p>
</template>
