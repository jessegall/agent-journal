<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import FindingText from "./FindingText.vue";

/**
 * A piece of code that breaks a rule, or that keeps it.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    code: string;
    fileName: string;
    isRight?: boolean;
}>();
</script>

<template>
    <figure class="m-0 min-w-0 rounded-field border border-line px-3 py-2.5" data-finding-example>
        <figcaption class="mb-2 flex items-center gap-1.75 text-small text-text-3">
            <Icon :name="isRight ? 'tick' : 'close'" :size="12" />
            {{ title }}
        </figcaption>
        <FindingText :code="code" :file-name="fileName" />
    </figure>
</template>
