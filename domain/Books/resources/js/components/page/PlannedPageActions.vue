<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";

/**
 * The ways to have a page written that is only planned.
 */

// ----------[ Setup ]----------

defineProps<{
    editHref: string;
}>();
</script>

<template>
    <div class="mt-6.5 flex flex-wrap gap-2" data-planned-page>
        <SecondaryButton :href="editHref" preserve-state preserve-scroll>
            {{ translate("books.frontend.page.write_yourself") }}
        </SecondaryButton>
    </div>
</template>
