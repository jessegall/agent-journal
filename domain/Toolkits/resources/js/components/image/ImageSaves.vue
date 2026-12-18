<script setup lang="ts">
import ListItem from "@components/list/ListItem.vue";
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
        <div role="list" class="border-t border-line" data-image-saves>
            <template v-for="save in saves" :key="save.number">
                <ListItem role="listitem" variant="two" static is-inset>
                    <template #title>{{ save.title }}</template>
                    <template #subline>{{ lineOf(save) }}</template>
                    <template v-if="!save.isInUse" #trail>
                        <GhostButton
                            :aria-label="translate('toolkits.frontend.image.restore_named', { number: save.number })"
                            data-image-restore
                            @click="$emit('restore', save)"
                        >
                            {{ translate("toolkits.frontend.image.restore") }}
                        </GhostButton>
                    </template>
                </ListItem>
            </template>
        </div>
    </TitledSection>
</template>
