<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import { dateTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { ImageSaveData } from "@/generated/types/toolkits";

/**
 * Every Save of an image, newest first: the toolkits it held, when and by whom.
 */

// ----------[ Setup ]----------

defineProps<{
    saves: readonly ImageSaveData[];
}>();

defineEmits<{
    restore: [save: ImageSaveData];
}>();

// ----------[ Methods ]----------

function lineOf(save: ImageSaveData): string {
    const facts = [dateTime(save.savedAt), save.savedBy];

    if (save.isInUse) facts.push(translate("toolkits.frontend.image.in_use"));

    return facts.filter(Boolean).join(" · ");
}
</script>

<template>
    <TitledSection
        :title="translate('toolkits.frontend.image.saves')"
        :level="3"
        :count="saves.length"
        compact
        is-inset
    >
        <ul role="list" class="border-t border-line" data-image-saves>
            <template v-for="save in saves" :key="save.number">
                <li class="flex items-center gap-2 border-b border-line py-2 pr-4 pl-6">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-field text-text">{{ save.title }}</p>
                        <p class="truncate text-small text-text-3">{{ lineOf(save) }}</p>
                    </div>
                    <template v-if="!save.isInUse">
                        <GhostButton
                            :aria-label="translate('toolkits.frontend.image.restore_named', { number: save.number })"
                            data-image-restore
                            @click="$emit('restore', save)"
                        >
                            {{ translate("toolkits.frontend.image.restore") }}
                        </GhostButton>
                    </template>
                </li>
            </template>
        </ul>
    </TitledSection>
</template>
