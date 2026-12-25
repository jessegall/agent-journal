<script setup lang="ts">
import { translate } from "@shared/translate";

/**
 * How many items of a folded group wait for somebody, with the mark the items themselves have.
 */

// ----------[ Setup ]----------

defineProps<{
    count: number;
}>();
</script>

<template>
    <span
        class="flex items-center gap-1 text-small text-tone-warn tabular-nums"
        :title="translate('core.frontend.layout.child_card_button.needs_you')"
        data-list-group-waiting
    >
        <span
            class="grid size-3.5 place-items-center rounded-full bg-tone-warn text-[10px] leading-none font-bold text-bg"
            aria-hidden="true"
        >
            !
        </span>
        {{ count }}
    </span>
</template>
