<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { FoundSignInData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";

/**
 * A sign-in that is already on the machine of the user, with taking it over in place of the form.
 */

// ----------[ Setup ]----------

defineProps<{
    found: FoundSignInData;
}>();

const emit = defineEmits<{
    use: [];
}>();
</script>

<template>
    <div
        class="flex min-h-14 items-center gap-3 rounded-lg border border-line-strong bg-raised py-2 pr-2.5 pl-3.5"
        data-found-sign-in
    >
        <Icon name="laptop" :size="16" class="flex-none text-text-3" />
        <span class="min-w-0 flex-1 text-body">
            <b class="block font-medium text-text">{{ translate("journal-links.frontend.machine.found") }}</b>
            <small class="block text-field wrap-anywhere text-text-3">{{ found.line }}</small>
        </span>
        <PrimaryButton data-found-use @click="emit('use')">{{ found.use.label }}</PrimaryButton>
    </div>
</template>
