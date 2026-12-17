<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useHostedActions } from "@/composables/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as a button, with a spinner while what it started still works; a plain link when all it does is
 * go to its address.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    action: PageActionData;
    isPrimary?: boolean;
    pending?: boolean;
}>();

// ----------[ Composables ]----------

const { linkOf, choose } = useHostedActions();

// ----------[ Computed ]----------

const href = computed(() => linkOf(props.action));

// ----------[ Methods ]----------

function press(event: Event): void {
    event.stopPropagation();

    if (href.value !== undefined) return;

    event.preventDefault();
    choose(props.action);
}
</script>

<template>
    <component
        :is="isPrimary ? PrimaryButton : SecondaryButton"
        size="small"
        :href="href"
        :download="action.isDownload"
        :pending="pending"
        @click="press"
    >
        <template v-if="action.icon"><Icon :name="action.icon" :size="12" /></template>
        {{ action.label }}
    </component>
</template>
