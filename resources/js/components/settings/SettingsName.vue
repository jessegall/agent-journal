<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import { useSearchedWords } from "@/composables/searchedWords";

/**
 * The name of one item of a settings page. With an address, or as a button, a press anywhere on the item opens it. A
 * changed setting has a dot in the margin, and the words searched for are marked.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    changeLabel?: string;
    href?: string | null;
    isButton?: boolean;
    isOpen?: boolean;
    disabledReason?: string | null;
}>();

const emit = defineEmits<{
    press: [];
}>();

const OVER_THE_ITEM =
    "text-left after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-focus";

// ----------[ Composables ]----------

const markedWords = useSearchedWords();
</script>

<template>
    <span class="min-w-0">
        <template v-if="changeLabel">
            <span class="mr-1.5 -ml-3 inline-block size-1.5 rounded-full bg-brand align-middle" data-setting-changed>
                <span class="sr-only">{{ changeLabel }}</span>
            </span>
        </template>
        <template v-if="href">
            <Link :href="href" :class="OVER_THE_ITEM" data-settings-name>{{ title }}</Link>
        </template>
        <template v-else-if="isButton">
            <BaseButton
                :class="OVER_THE_ITEM"
                :aria-expanded="isOpen"
                :disabled="Boolean(disabledReason)"
                :title="disabledReason ?? undefined"
                data-settings-name
                @click="emit('press')"
            >
                {{ title }}
            </BaseButton>
        </template>
        <template v-else>
            <span data-settings-name><HighlightedText :text="title" :words="markedWords" /></span>
        </template>
    </span>
</template>
