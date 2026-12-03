<script setup lang="ts">
import Button from "@library/Button";
import Dot from "@library/Dot";
import { load, chatSubagents } from "@library/loaders";
import type { SubagentData, SubagentsData } from "@generated/types/chat";
import { ref } from "vue";
import { agentStates } from "../../sessionLooks";

/**
 * One child in the Agents at work tree: its status dot and word, its name, and a fold that reads its own children the
 * first time it opens. Choosing the row picks the child.
 */
const props = defineProps<{ child: SubagentData; depth: number; selectedChildId: string | null }>();
const emit = defineEmits<{ select: [child: SubagentData] }>();

const isOpen = ref(false);
const branch = ref<SubagentsData | null>(null);

function toggle(): void {
    isOpen.value = !isOpen.value;

    if (isOpen.value && branch.value === null) {
        load(chatSubagents, { agentId: props.child.id }).then((answer) => {
            if (answer.status === "ok") branch.value = answer.value;
        });
    }
}
</script>

<template>
    <li>
        <div
            :class="['flex items-center gap-2 py-1.5 pr-3', child.id === selectedChildId ? 'bg-sel' : 'hover:bg-hover']"
            :style="{ paddingLeft: `${12 + depth * 16}px` }"
            :data-agent-row="child.id"
        >
            <template v-if="child.childCount > 0">
                <Button
                    variant="bare"
                    class="w-4 text-text-3"
                    :aria-expanded="isOpen"
                    :aria-label="`Children of ${child.name}`"
                    @click="toggle"
                >
                    {{ isOpen ? "▾" : "▸" }}
                </Button>
            </template>
            <template v-else><span class="w-4" /></template>
            <Button
                variant="bare"
                class="flex min-w-0 flex-1 items-center gap-2 text-left"
                @click="emit('select', child)"
            >
                <Dot :state="agentStates[child.status.sessionState]" />
                <span class="truncate">{{ child.name }}</span>
                <span class="ml-auto flex-none text-badge text-text-3">{{ child.status.label }}</span>
            </Button>
        </div>
        <template v-if="isOpen && branch">
            <ul role="group">
                <template v-for="grandchild in branch.children" :key="grandchild.id">
                    <AgentTreeRow
                        :child="grandchild"
                        :depth="depth + 1"
                        :selected-child-id="selectedChildId"
                        @select="(chosen) => emit('select', chosen)"
                    />
                </template>
            </ul>
        </template>
    </li>
</template>
