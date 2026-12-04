<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import TerminalBlock from "@components/display/TerminalBlock.vue";
import EarlierLinesButton from "../terminal/EarlierLinesButton.vue";
import { useTerminalOutput } from "../../composables/useTerminalOutput";
import type { ConsoleOutputNode } from "@shared/dockCards";

/**
 * The newest lines of a run in the library's terminal, flush to the card's edges, with its page when it has one.
 * Scrolling to its top reads the earlier lines a page at a time, and the lines its run prints next are added below.
 */
const props = defineProps<{ node: ConsoleOutputNode }>();

const output = useTerminalOutput(() => ({
    blocks: props.node.blocks,
    earlier: props.node.earlier,
    later: props.node.later,
}));
</script>

<template>
    <div class="flex flex-col" data-console-output>
        <TerminalBlock :language="node.stream" flush @reached-top="output.readEarlier()">
            <template v-if="output.hasEarlier.value" #before>
                <div class="px-3">
                    <EarlierLinesButton
                        :is-reading="output.isReadingEarlier.value"
                        :has-failed="output.hasFailed.value"
                        @read="output.readEarlier()"
                    />
                </div>
            </template>
            {{ output.lines.value.join("\n") }}
            <template v-if="node.open" #actions>
                <Link :href="node.open.href" class="text-caption underline">Open the output</Link>
            </template>
        </TerminalBlock>
    </div>
</template>
