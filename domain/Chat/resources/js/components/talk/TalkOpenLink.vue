<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The link of a card that opens the talk with an agent beside the chat.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
    name: string;
}>();
</script>

<template>
    <Link
        :href="href"
        preserve-scroll
        preserve-state
        class="-mr-1.5 flex h-6 flex-none items-center gap-0.5 rounded-control pr-1 pl-1.5 text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
        :aria-label="translate('chat.frontend.list.started_agent.open_named', { name })"
    >
        {{ translate("core.frontend.words.open") }}
        <Icon name="chevron" :size="12" />
    </Link>
</template>
