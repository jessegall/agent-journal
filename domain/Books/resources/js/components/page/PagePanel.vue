<script setup lang="ts">
import { inject } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { panelCloseHrefKey } from "./panelCloseHref";

/**
 * What is open beside a page of a book, under its name; where the page has no room beside it, a card at the bottom of the
 * screen.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    title: string;
}>();

// ----------[ Composables ]----------

const closeHref = inject(panelCloseHrefKey);
</script>

<template>
    <section
        :aria-label="title"
        class="mb-6 flex max-h-[60dvh] flex-col @max-[1048px]/reading:fixed @max-[1048px]/reading:inset-x-2 @max-[1048px]/reading:bottom-2 @max-[1048px]/reading:z-20 @max-[1048px]/reading:mb-0 @max-[1048px]/reading:rounded-card @max-[1048px]/reading:border @max-[1048px]/reading:border-border-2 @max-[1048px]/reading:bg-raised @max-[1048px]/reading:p-2 @max-[1048px]/reading:shadow-lg"
        data-page-panel
    >
        <header class="flex h-9 flex-none items-center gap-2 text-body text-text-3 @max-[1048px]/reading:px-2">
            <Icon :name="icon" :size="13" />
            <h2 class="m-0 min-w-0 flex-1 truncate font-normal">{{ title }}</h2>
            <CloseButton
                :label="translate('core.frontend.words.close')"
                :href="closeHref"
                preserve-state
                preserve-scroll
            />
        </header>
        <div class="min-h-0 overflow-y-auto" scroll-region><slot /></div>
    </section>
</template>
