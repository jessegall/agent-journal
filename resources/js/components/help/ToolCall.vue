<script setup lang="ts">
import { computed } from "vue";
import CallLine from "@components/help/CallLine.vue";
import { callLines, callText } from "@components/help/toolCall";
import CodeFrame from "@components/reading/CodeFrame.vue";
import CodeTab from "@components/reading/CodeTab.vue";
import { useToolShapes } from "@/composables/toolShapes";
import { translate } from "@shared/translate";
import { useStoredChoice } from "@shared/useStoredChoice";
import type { ToolFieldData } from "@/generated/types/core";

/**
 * An example call of a tool, with the fields a call needs or with all of them, in the shapes the reader chose.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    fields: ToolFieldData[];
}>();

// ----------[ Composables ]----------

const shapes = useToolShapes();
const extent = useStoredChoice("tool-call", ["required", "all"]);

// ----------[ Computed ]----------

const lines = computed(() => callLines(props.fields, { isWhole: extent.value === "all", shapes: shapes.value }));
</script>

<template>
    <div data-tool-call>
        <CodeFrame :label="translate('core.frontend.help.call')" :text="callText(lines)">
            <template #tabs>
                <CodeTab
                    :label="translate('core.frontend.help.required')"
                    :is-chosen="extent === 'required'"
                    @choose="extent = 'required'"
                />
                <CodeTab
                    :label="translate('core.frontend.help.all')"
                    :is-chosen="extent === 'all'"
                    @choose="extent = 'all'"
                />
            </template>
            <div class="px-3.5 py-2.5 font-mono text-small leading-5 max-[760px]:px-4" tabindex="0">
                <template v-for="(line, at) in lines" :key="at">
                    <CallLine :line="line" />
                </template>
            </div>
        </CodeFrame>
    </div>
</template>
