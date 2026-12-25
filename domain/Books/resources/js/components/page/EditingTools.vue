<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import { pageSaving } from "../../pageSaving";

/**
 * The bar above a page of a book you write in: whether it is saved, and Done, which goes back to reading.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
}>();

// ----------[ Computed ]----------

const hasFailed = computed(() => pageSaving.value?.state === "failed" || pageSaving.value?.state === "changed");

const line = computed(() => {
    if (hasFailed.value) return translate("core.frontend.editor.not_saved");

    return pageSaving.value?.state === "unsaved"
        ? translate("core.frontend.feedback.save_mark.saving")
        : translate("core.frontend.feedback.save_mark.saved");
});
</script>

<template>
    <span class="px-2 text-field" :class="hasFailed ? 'text-danger-text' : 'text-text-3'" role="status" data-page-saved>
        {{ line }}
    </span>
    <template v-if="hasFailed">
        <SecondaryButton class="mr-1.5" data-save-again @click="pageSaving?.save()">
            {{ translate("core.frontend.words.try_again") }}
        </SecondaryButton>
    </template>
    <PrimaryButton :href="href" preserve-state preserve-scroll data-page-done>
        {{ translate("books.frontend.page.done") }}
    </PrimaryButton>
</template>
