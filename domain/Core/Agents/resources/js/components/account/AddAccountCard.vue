<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { PageActionData } from "@generated/types/core";

/**
 * The last card of the accounts, with a line of dashes: it adds an account. It is as high as the cards beside it.
 */

// ----------[ Setup ]----------

defineProps<{
    action: PageActionData;
    line: string;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <BaseButton
        class="flex min-h-19 w-full cursor-pointer flex-col items-center justify-center gap-2.5 rounded-[12px] border border-dashed border-border-3 p-3.5 text-center hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus sm:row-span-3 sm:min-h-53"
        data-add-account
        @click="choose(action)"
    >
        <IconTile><Icon name="plus" :size="16" /></IconTile>
        <span class="grid min-w-0 gap-px">
            <b class="text-body font-medium text-text">{{ action.label }}</b>
            <small class="text-small text-text-3">{{ line }}</small>
        </span>
    </BaseButton>
</template>
