<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { translate } from "@shared/translate";

/**
 * On a phone, the contents that are changed on the whole screen, with Done above them.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    done: [];
}>();
</script>

<template>
    <section
        class="fixed inset-0 z-(--z-dialog) flex flex-col bg-bg"
        :aria-label="translate('core.frontend.reading.contents')"
        data-phone-contents-editor
    >
        <header class="flex h-11 flex-none items-center justify-between border-b border-line pr-1 pl-4">
            <h2 class="m-0 text-[15px] font-semibold text-text">{{ translate("core.frontend.reading.contents") }}</h2>
            <PrimaryButton size="touch" data-contents-done @click="emit('done')">
                {{ translate("core.frontend.reading.done") }}
            </PrimaryButton>
        </header>
        <div class="min-h-0 flex-1 overflow-y-auto px-2 py-4"><slot /></div>
    </section>
</template>
