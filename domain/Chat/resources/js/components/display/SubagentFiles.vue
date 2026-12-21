<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import Icon from "@components/icon/Icon.vue";
import PathText from "@components/text/PathText.vue";
import type { SubagentFileData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { useShownPaths } from "@shared/shownPath";

/**
 * The files a subagent changed, each with the lines it added and removed.
 */

// ----------[ Setup ]----------

defineProps<{
    files: SubagentFileData[];
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <TitledSection
        :title="translate('chat.frontend.display.subagent_files.title')"
        :level="3"
        :count="files.length"
        compact
        is-inset
    >
        <template v-if="files.length === 0">
            <p class="px-6 text-body text-text-3">{{ translate("chat.frontend.display.subagent_files.none") }}</p>
        </template>
        <template v-else>
            <ul data-subagent-files>
                <template v-for="file in files" :key="file.path">
                    <li class="flex items-center gap-2 border-t border-line px-6 py-2 text-body">
                        <Icon name="file" :size="14" class="flex-none text-text-3" />
                        <PathText class="flex-1" :path="shown(file.path)" />
                        <span class="text-small text-tone-good tabular-nums">+{{ file.added }}</span>
                        <span class="text-small text-danger tabular-nums">−{{ file.removed }}</span>
                    </li>
                </template>
            </ul>
        </template>
    </TitledSection>
</template>
