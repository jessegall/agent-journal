<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useHostedActions } from "@/composables/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as a button; a plain link when all it does is go to its address.
 */
const props = defineProps<{ action: PageActionData; isPrimary?: boolean }>();

const { linkOf, choose } = useHostedActions();
const href = computed(() => linkOf(props.action));

function press(event: Event): void {
    event.stopPropagation();

    if (href.value !== undefined) return;

    event.preventDefault();
    choose(props.action);
}
</script>

<template>
    <component :is="isPrimary ? PrimaryButton : SecondaryButton" size="small" :href="href" @click="press">
        <template v-if="action.icon"><Icon :name="action.icon" :size="12" /></template>
        {{ action.label }}
    </component>
</template>
