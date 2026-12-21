<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The one line a talk leaves once you resolved it, with Undo.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    undo: [];
}>();
</script>

<template>
    <div class="flex h-10 items-center gap-2 text-field text-text-2" role="status" data-comment-done>
        <Icon name="tick" :size="14" class="text-tone-good" />
        <span class="flex-1">{{ translate("comments.frontend.text.resolved") }}</span>
        <GhostButton size="small" data-comment-undo @click="emit('undo')">
            {{ translate("comments.frontend.text.undo") }}
        </GhostButton>
        <slot />
    </div>
</template>
