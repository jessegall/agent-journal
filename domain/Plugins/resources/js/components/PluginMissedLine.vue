<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * One line of what a check could not look at: a rule or a number of files, the first of those files, and why.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    title: string | null;
    files: readonly string[];
    count?: number;
    reason: string | null;
}>();

// ----------[ Computed ]----------

const unnamed = computed(() => (props.count ?? 0) - props.files.length);
</script>

<template>
    <li
        class="flex min-h-12 flex-wrap items-center gap-x-2.5 gap-y-0.5 py-1.5 text-field"
        data-plugin-missed
    >
        <Icon name="alert" :size="15" class="flex-none text-tone-warn" />
        <span class="min-w-40 flex-1 wrap-anywhere">
            <template v-if="title">
                <span class="block text-text">{{ title }}</span>
            </template>
            <code v-for="file in files" :key="file" class="block text-small text-text-3">{{ file }}</code>
            <template v-if="unnamed > 0">
                <span class="block text-small text-text-3">
                    {{ translate("plugins.frontend.plugin_missed.more", { count: unnamed }) }}
                </span>
            </template>
        </span>
        <span class="text-small wrap-anywhere text-text-2">{{ reason }}</span>
    </li>
</template>
