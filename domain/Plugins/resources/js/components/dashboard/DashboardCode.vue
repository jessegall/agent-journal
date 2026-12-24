<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import type { DashboardCodeBlockData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { useColoredCode } from "../../composables/coloredCode";

/**
 * Text in a fixed font with Copy, with its line numbers and the lines that matter when the plugin gave them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: DashboardCodeBlockData;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

const lines = useColoredCode(
    () => props.block.text,
    () => props.block.title ?? "",
);

// ----------[ Computed ]----------

const marked = computed(() => new Set(props.block.marked));
const isCopied = computed(() => outcome.value === "copied");
</script>

<template>
    <section class="min-w-0 overflow-hidden rounded-card border border-border" data-dashboard-code>
        <header class="flex h-9 items-center gap-2 border-b border-line pr-1 pl-3.5">
            <h2 class="m-0 min-w-0 flex-1 truncate text-small font-medium text-text">{{ block.title }}</h2>
            <IconButton
                :icon="isCopied ? 'done' : 'copy'"
                size="sm"
                tooltip
                :label="
                    translate(
                        isCopied ? 'core.frontend.display.copyable_text.copied' : 'core.frontend.words.copy',
                    )
                "
                @click="copy(block.text)"
            />
        </header>
        <pre
            tabindex="0"
            class="m-0 overflow-x-auto bg-code-bg py-2 font-mono text-small leading-5 text-text outline-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        ><code class="block w-max min-w-full"><span
            v-for="(pieces, index) in lines"
            :key="index"
            class="block h-5 pr-6 whitespace-pre"
            :class="[block.firstLine === null ? 'pl-3.5' : 'pl-0', { 'bg-sel': marked.has(index + (block.firstLine ?? 1)) }]"
            :data-dashboard-code-line="index + (block.firstLine ?? 1)"
        ><span
                v-if="block.firstLine !== null"
                class="inline-block w-12 pr-4 text-right text-text-3 select-none"
            >{{ index + block.firstLine }}</span><span
                v-for="(piece, position) in pieces"
                :key="position"
                :class="piece.classes"
            >{{ piece.text }}</span></span></code></pre>
    </section>
</template>
