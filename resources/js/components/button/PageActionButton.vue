<script setup lang="ts">
import { computed } from "vue";
import type { FramedButtonProps } from "@components/button/buttonProps";
import DangerButton from "@components/button/DangerButton.vue";
import DangerOutlineButton from "@components/button/DangerOutlineButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { isAsked } from "@shared/askedActions";
import { useHostedActions } from "@shared/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as a button, red when it cannot be undone, with a spinner from the moment it is chosen until what it started is done; a
 * plain link when all it does is go to its address. One that cannot be chosen now says why when it is pointed at. Among the content of a
 * page it is outlined, and a quiet or ghost one has no frame; a ghost one keeps the red of what cannot be undone.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        action: PageActionData;
        isPrimary?: boolean;
        isOutlined?: boolean;
        isQuiet?: boolean;
        isNeutral?: boolean;
        isGhost?: boolean;
        pending?: boolean;
        size?: FramedButtonProps["size"];
    }>(),
    {
        size: "small",
    },
);

// ----------[ Composables ]----------

const { linkOf, choose } = useHostedActions();

// ----------[ Computed ]----------

const href = computed(() => linkOf(props.action));
const look = computed(lookOf);
const isDisabled = computed(() => Boolean(props.action.disabledReason));

// ----------[ Methods ]----------

function lookOf(): typeof PrimaryButton {
    if (props.isNeutral) return SecondaryButton;
    if (props.isGhost) return GhostButton;
    if (props.action.isDangerous) return props.isOutlined ? DangerOutlineButton : DangerButton;
    if (props.isQuiet) return GhostButton;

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
        :size="size"
        :class="{ 'text-danger': isGhost && action.isDangerous }"
        :href="href"
        :download="action.isDownload"
        :pending="pending || isAsked(action)"
        :disabled="isDisabled"
        :title="action.disabledReason ?? undefined"
        @click="press"
    >
        <template v-if="action.icon"><Icon :name="action.icon" :size="12" /></template>
        <span class="truncate" :class="{ '@max-md:sr-only': action.isIconWhenNarrow }">{{ action.label }}</span>
    </component>
</template>
