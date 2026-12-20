<script setup lang="ts">
import { computed } from "vue";
import DangerButton from "@components/button/DangerButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as a button, red when it cannot be undone, with a spinner while what it started still works; a
 * plain link when all it does is go to its address. One that cannot be chosen now says why when it is pointed at.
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
const look = computed(lookOf);
const isDisabled = computed(() => Boolean(props.action.disabledReason));

// ----------[ Methods ]----------

function lookOf(): typeof PrimaryButton {
    if (props.action.isDangerous) return DangerButton;

    return props.isPrimary ? PrimaryButton : SecondaryButton;
}

function press(event: Event): void {
    event.stopPropagation();

    if (href.value !== undefined) return;

    event.preventDefault();
    choose(props.action);
}
</script>

<template>
    <component
        :is="look"
        size="small"
        :href="href"
        :download="action.isDownload"
        :pending="pending"
        :disabled="isDisabled"
        :title="action.disabledReason ?? undefined"
        @click="press"
    >
        <template v-if="action.icon"><Icon :name="action.icon" :size="12" /></template>
        {{ action.label }}
    </component>
</template>
