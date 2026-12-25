<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import LinkedText from "@components/text/LinkedText.vue";

/** The heading and text of a log line. */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    important?: boolean;
    importantLabel: string;
}>();
</script>

<template>
    <p class="flex flex-wrap items-center gap-x-1.5 text-small text-text-3">
        <slot />
        <template v-if="important">
            <span class="flex items-center gap-1 text-tone-warn">
                <Icon name="flag" :size="12" />
                {{ importantLabel }}
            </span>
        </template>
    </p>
    <p class="whitespace-pre-wrap text-text [overflow-wrap:anywhere]"><LinkedText :text="text" /></p>
</template>
