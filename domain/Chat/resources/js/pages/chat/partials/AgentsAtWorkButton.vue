<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Dot from "@components/feedback/Dot.vue";
import type { SubagentData, SubagentsData } from "@generated/types/chat";
import { computed } from "vue";
import { agentStates } from "../../../sessionStyles";

/**
 * The chat bar's way to the subagents the chat's agent dispatched, with a working dot while one of them works; hidden
 * while it dispatched none. They are the page's live subagents prop, so a new child appears without a read of its own.
 */
const emit = defineEmits<{ open: [] }>();

const page = usePage<{ subagents?: SubagentsData }>();
const children = computed(() => page.props.subagents?.children);
const isOneWorking = computed(() => children.value?.some(isWorking));

function isWorking(child: SubagentData): boolean {
    return agentStates[child.status.sessionStatus] === "working";
}
</script>

<template>
    <template v-if="children && children.length > 0">
        <Button variant="ghost" size="sm" data-agents-at-work-button @click="emit('open')">
            <template v-if="isOneWorking"><Dot state="working" /></template>
            Subagents · {{ children.length }}
        </Button>
    </template>
</template>
