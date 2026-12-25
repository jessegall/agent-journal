<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ToolLine from "@components/help/ToolLine.vue";
import ReadingState from "@components/reading/ReadingState.vue";
import { translate } from "@shared/translate";
import type { HelpToolPage } from "@/generated/types/core";

/**
 * What stands where a tool was that is gone: its name, the way to all tools, and those whose name is closest.
 */

// ----------[ Setup ]----------

defineProps<Pick<HelpToolPage, "missingTool">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <template v-if="missingTool">
        <div class="mx-auto flex max-w-150 flex-col pt-[calc(26dvh-54px)]" data-missing-tool>
            <ReadingState
                icon="code"
                :title="translate('core.frontend.help.tool_is_gone')"
                :about="missingTool.name"
                is-name
            >
                <SecondaryButton :href="missingTool.listHref">
                    {{ translate("core.frontend.help.all_tools") }}
                </SecondaryButton>
            </ReadingState>
            <h2 class="m-0 mt-7.5 mb-0.75 text-small leading-5 font-normal text-text-3">
                {{ translate("core.frontend.help.close_to_it") }}
            </h2>
            <template v-for="tool in missingTool.similar" :key="tool.name">
                <ToolLine :tool="tool" is-narrow />
            </template>
        </div>
    </template>
</template>
