<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import ToolAnswer from "@components/help/ToolAnswer.vue";
import ToolCall from "@components/help/ToolCall.vue";
import ToolFields from "@components/help/ToolFields.vue";
import ToolGivesBack from "@components/help/ToolGivesBack.vue";
import RelatedLinks from "@components/reading/RelatedLinks.vue";
import { provideToolShapes } from "@/composables/toolShapes";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import type { HelpToolPage } from "@/generated/types/core";

/**
 * The page about one tool: its name, what it does, the fields it takes and gives back, and beside them an example of both.
 */

// ----------[ Setup ]----------

defineProps<Pick<HelpToolPage, "tool">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const isCopied = computed(() => outcome.value === "copied");

const copyLabel = computed(() =>
    translate(isCopied.value ? "core.frontend.display.copyable_text.copied" : "core.frontend.words.copy"),
);

// ----------[ Lifecycle ]----------

provideToolShapes();
</script>

<template>
    <template v-if="tool">
        <article :key="tool.name" class="@container flex flex-col" data-help-tool>
            <header class="-mt-2 max-[760px]:mt-1">
                <div class="flex items-center gap-1.5">
                    <h1
                        class="m-0 min-w-0 font-mono text-[24px] leading-8 font-medium [overflow-wrap:anywhere] text-text max-[760px]:text-[19px]"
                    >
                        {{ tool.name }}
                    </h1>
                    <IconButton :icon="isCopied ? 'tick' : 'copy'" :label="copyLabel" @click="copy(tool.name)" />
                </div>
                <p
                    class="tool-text m-0 mt-2 max-w-160 text-[16px] leading-6.5 text-text max-[760px]:mt-3.5 max-[760px]:text-[15px] max-[760px]:leading-6"
                    v-html="tool.description"
                />
            </header>
            <div class="tool-columns mt-8">
                <div class="flex min-w-0 flex-col gap-5.5">
                    <ToolFields :fields="tool.fields" />
                    <template v-if="tool.answer"><ToolGivesBack :answer="tool.answer" /></template>
                </div>
                <div class="flex min-w-0 flex-col gap-3.5">
                    <ToolCall :fields="tool.fields" />
                    <template v-if="tool.answer"><ToolAnswer :answer="tool.answer" /></template>
                </div>
            </div>
            <template v-if="tool.related.length > 0">
                <footer class="mt-16 border-t border-line pt-7">
                    <RelatedLinks :links="tool.related" />
                </footer>
            </template>
        </article>
    </template>
</template>
