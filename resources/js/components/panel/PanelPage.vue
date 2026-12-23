<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import Spinner from "@components/feedback/Spinner.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

/**
 * The page below a header that stands still: a spinner while it loads, and what went wrong when it does not come.
 */

// ----------[ Setup ]----------

defineProps<{
    isLoading?: boolean;
    hasFailed?: boolean;
}>();

const emit = defineEmits<{
    tryAgain: [];
}>();
</script>

<template>
    <template v-if="hasFailed">
        <EmptyState :title="translate('core.frontend.panel.content.failed')" class="flex-1" data-panel-failed>
            <SecondaryButton size="small" @click="emit('tryAgain')">
                {{ translate("core.frontend.panel.content.try_again") }}
            </SecondaryButton>
        </EmptyState>
    </template>
    <template v-else-if="isLoading">
        <div class="grid shown-late flex-1 place-items-center p-4 text-text-3" aria-busy="true" data-panel-loading>
            <Spinner size="md" />
        </div>
    </template>
    <template v-else><slot /></template>
</template>
