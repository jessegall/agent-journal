<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";

/**
 * On a phone, the bar above the page: the way back, where the page stands, and its contents and search. A page can put
 * its own buttons around the contents, in place of the search. While a page is written in, only its own buttons stand there.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    backLabel: string;
    hasContents: boolean;
    isWriting: boolean;
    searchLabel: string | null;
}>();

defineSlots<{
    start?(): unknown;
    end?(): unknown;
}>();

const emit = defineEmits<{
    back: [];
    contents: [];
    search: [];
}>();
</script>

<template>
    <header
        class="hidden h-11 flex-none items-center gap-2.5 border-b border-line px-2 max-[760px]:flex"
        data-phone-bar
    >
        <template v-if="!isWriting">
            <IconButton icon="chevron-back" size="lg" :label="backLabel" @click="emit('back')" />
        </template>
        <p class="m-0 min-w-0 flex-1 truncate text-[15px] font-semibold text-text" :class="{ 'pl-2': isWriting }">
            {{ title }}
        </p>
        <slot name="start" />
        <template v-if="hasContents && !isWriting">
            <IconButton
                icon="sequence"
                size="lg"
                :label="translate('core.frontend.reading.contents')"
                haspopup="dialog"
                @click="emit('contents')"
            />
        </template>
        <slot name="end">
            <template v-if="hasContents && searchLabel">
                <IconButton icon="search" size="lg" class="ml-2" :label="searchLabel" @click="emit('search')" />
            </template>
        </slot>
    </header>
</template>
