<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import TerminalBlock from "@components/display/TerminalBlock.vue";
import type { ConsoleOutputNode } from "@shared/dockCards";

/**
 * The last lines of a stream in the library's terminal, flush to the card's edges, whether earlier lines were left out,
 * and its page when it has one.
 */
defineProps<{ node: ConsoleOutputNode }>();
</script>

<template>
    <div class="flex flex-col" data-console-output>
        <TerminalBlock :language="node.stream" flush>
            {{ node.lines.join("\n") }}
            <template v-if="node.open" #actions>
                <Link :href="node.open.href" class="text-caption underline">Open the output</Link>
            </template>
        </TerminalBlock>
        <template v-if="node.isTruncated">
            <span class="px-3 py-1 text-caption text-text-4">Earlier lines are left out.</span>
        </template>
    </div>
</template>
