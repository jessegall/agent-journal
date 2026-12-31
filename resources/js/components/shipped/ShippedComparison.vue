<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import CloseButton from "@components/button/CloseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import LoadingBar from "@components/feedback/LoadingBar.vue";
import Icon from "@components/icon/Icon.vue";
import ShippedPart from "@components/shipped/ShippedPart.vue";
import { translate } from "@shared/translate";
import type { ShippedPartData, ShippedStateData } from "@/generated/types/core";

/**
 * A changed shipped record beside its original, part by part, side by side on a wide page and stacked on a phone.
 * With a new version each part is taken or kept by itself, and a part it leaves alone stays the user's.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
    state: ShippedStateData;
    parts?: ShippedPartData[];
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <article class="@container relative flex h-full min-w-0 flex-col bg-bg" data-shipped-comparison>
        <header class="flex min-h-11 flex-none items-center gap-2 border-b border-line pr-2 pl-6 @max-2xl:pl-3">
            <BaseButton class="min-w-0 truncate text-empty text-text-3 hover:text-text" @click="emit('close')">
                {{ name }}
            </BaseButton>
            <Icon name="chevron" :size="12" />
            <h2 class="flex-none text-empty font-semibold text-text">{{ state.mark }}</h2>
            <span class="flex-1" />
            <template v-if="state.keep">
                <PageActionButton :action="state.keep" is-quiet />
            </template>
            <template v-if="state.take">
                <PageActionButton :action="state.take" is-primary />
            </template>
            <template v-if="state.reset">
                <PageActionButton :action="state.reset" is-quiet />
            </template>
            <CloseButton :label="translate('core.frontend.words.close')" @click="emit('close')" />
        </header>
        <LoadingBar :is-loading="parts === undefined" />
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <div class="hidden grid-cols-2 border-b border-line text-small text-text-3 @2xl:grid">
                <span class="border-r border-line px-6 py-3">{{ state.mineLabel }}</span>
                <span class="px-6 py-3">{{ state.originalLabel }}</span>
            </div>
            <template v-for="part in parts ?? []" :key="part.part">
                <ShippedPart :part="part" :state="state" />
            </template>
        </div>
    </article>
</template>
