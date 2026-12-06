<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import TerminalBlock from "@components/display/TerminalBlock.vue";
import type { ConsoleOutputNode } from "@generated/types/chat";
import TerminalOutput from "../terminal/TerminalOutput.vue";

defineProps<{ node: ConsoleOutputNode; path: string }>();
</script>

<template>
    <div class="flex flex-col" data-console-output>
        <TerminalOutput :selector="node.selector" :placement="path" dock #default="{ lines }">
            <TerminalBlock :language="node.stream" flush>
                <span data-terminal-items>
                    <span v-for="line in lines" :key="line.key" class="block min-h-[1em]" :data-byte-line="line.key" :data-partial="line.partial">{{ line.text }}</span>
                </span>
                <template v-if="node.open" #actions>
                    <Link :href="node.open.href" class="text-caption underline">Open the output</Link>
                </template>
            </TerminalBlock>
        </TerminalOutput>
    </div>
</template>
