<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ImageShowPage } from "@generated/types/toolkits";

/**
 * The build of an image: under way, or why it failed with what can be done about it, or Rebuild for one that is as it was
 * built.
 */

// ----------[ Setup ]----------

defineProps<Pick<ImageShowPage, "image"> & { buildHref: string; isSending: boolean }>();

const emit = defineEmits<{
    send: [href: string];
    editTool: [];
}>();
</script>

<template>
    <template v-if="image.isBuilding">
        <div class="flex items-center gap-2 text-small text-text-2" data-image-building>
            <Icon name="refresh" :size="14" class="animate-spin" />
            {{ translate("toolkits.frontend.image_editor.building") }}
        </div>
    </template>
    <template v-if="image.failure">
        <div class="flex flex-col gap-2 rounded-card border border-line p-3" data-image-failed>
            <p class="text-small font-semibold text-danger">
                {{ translate("toolkits.frontend.image_editor.failed") }}
            </p>
            <pre class="overflow-x-auto text-small text-text">{{ image.failure }}</pre>
            <p class="text-small text-text-3">{{ translate("toolkits.frontend.image_editor.keeps") }}</p>
            <div class="flex gap-2">
                <template v-if="image.failedTool">
                    <SecondaryButton size="small" data-image-edit-tool @click="emit('editTool')">
                        {{ translate("toolkits.frontend.image_editor.edit_tool") }}
                    </SecondaryButton>
                </template>
                <template v-if="image.retryHref">
                    <GhostButton size="small" :disabled="isSending" @click="emit('send', image.retryHref)">
                        {{ translate("core.frontend.words.retry") }}
                    </GhostButton>
                </template>
            </div>
        </div>
    </template>
    <template v-else-if="image.changes.length === 0 && image.canBuild">
        <div>
            <SecondaryButton size="small" :disabled="isSending" @click="emit('send', buildHref)">
                {{ translate("toolkits.frontend.image_editor.rebuild") }}
            </SecondaryButton>
        </div>
    </template>
</template>
