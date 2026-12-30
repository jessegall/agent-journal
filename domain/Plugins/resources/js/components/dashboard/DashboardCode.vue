<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import CodeLines from "@components/code/CodeLines.vue";
import type { LineLook } from "@components/code/lineLook";
import type { DashboardCodeBlockData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";

/**
 * Text in a fixed font with Copy, with its line numbers and the lines that matter when the plugin gave them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: DashboardCodeBlockData;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const looks = computed(
    () => new Map(props.block.marked.map((line): [number, LineLook] => [line, { tone: "selected" }])),
);
const isCopied = computed(() => outcome.value === "copied");
</script>

<template>
    <section class="min-w-0 overflow-hidden rounded-card border border-border" data-dashboard-code>
        <header class="flex h-9 items-center gap-2 border-b border-line pr-1 pl-3.5">
            <h2 class="m-0 min-w-0 flex-1 truncate text-small font-medium text-text">{{ block.title }}</h2>
            <IconButton
                :icon="isCopied ? 'tick' : 'copy'"
                size="sm"
                tooltip
                :label="translate(isCopied ? 'core.frontend.display.copyable_text.copied' : 'core.frontend.words.copy')"
                @click="copy(block.text)"
            />
        </header>
        <CodeLines
            tabindex="0"
            class="py-2 text-small leading-5 outline-none [--code-end:1.5rem] [--number-gap:1rem] [--number-width:2rem] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
            :class="{ '[--code-start:0.875rem]': block.firstLine === null }"
            :code="block.text"
            :file-name="block.title ?? ''"
            :first-line="block.firstLine"
            :looks="looks"
        />
    </section>
</template>
