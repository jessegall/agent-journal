<script setup lang="ts">
import HeaderActions from "@components/reader/HeaderActions.vue";
import PageViews from "@components/list/PageViews.vue";
import type { PageActionData, ReaderPage } from "@shared/CoreTypes";

defineProps<{ page?: ReaderPage; title?: string; abstract?: string; compact?: boolean }>();
const emit = defineEmits<{ dialog: [action: PageActionData] }>();
</script>

<template>
    <article data-reader class="flex flex-col" :class="{ 'max-w-190': !compact }">
        <header :class="compact ? 'px-4 pt-4' : 'px-5.5 pt-4.5'">
            <template v-if="$slots.meta">
                <div class="mb-1 flex min-h-[18px] items-center gap-2 text-badge text-text-3">
                    <slot name="meta" />
                </div>
            </template>
            <div class="flex items-center gap-3.5">
                <template v-if="$slots.leading">
                    <slot name="leading" />
                </template>
                <div class="min-w-0 flex-1">
                    <div class="flex items-start gap-3">
                        <h2 class="flex-1 text-title font-semibold text-text">
                            {{ page?.title ?? title }}
                        </h2>
                        <div class="flex items-center gap-2">
                            <template v-if="page"><HeaderActions :actions="page.actions" @dialog="emit('dialog', $event)" /></template>
                            <slot name="actions" />
                        </div>
                    </div>
                    <template v-if="page?.subtitle ?? abstract">
                        <p class="mt-1 text-body text-text-2">{{ page?.subtitle ?? abstract }}</p>
                    </template>
                </div>
            </div>
        </header>
        <template v-if="page && page.tabs.length > 0"><PageViews :views="page.tabs" /></template>
        <div :class="compact ? 'space-y-4 p-4' : 'px-5.5 pb-4.5'"><slot /></div>
    </article>
</template>
