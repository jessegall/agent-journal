<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * What stands before the words of the Spotlight: the search icon, a spinner while a search is slow, or the way back
 * from a second step with its name.
 */

// ----------[ Setup ]----------

defineProps<{
    step: string | null;
    isSlow: boolean;
}>();

const emit = defineEmits<{
    back: [];
}>();
</script>

<template>
    <template v-if="step">
        <IconButton icon="back" :label="translate('core.frontend.spotlight.back')" @click="emit('back')" />
        <span class="max-w-1/2 flex-none truncate rounded-control bg-sel px-2 py-1 text-field text-text">
            {{ step }}
        </span>
    </template>
    <template v-else>
        <span class="grid size-4 flex-none place-items-center text-text-3">
            <Spinner v-if="isSlow" size="md" data-search-spinner />
            <Icon v-else name="search" :size="16" />
        </span>
    </template>
</template>
