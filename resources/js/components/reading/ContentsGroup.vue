<script setup lang="ts">
import type { IconName } from "@components/icon/Icon.vue";
import ContentsLink from "@components/reading/ContentsLink.vue";

/**
 * Lines that belong together above the rest of the contents, with a line under them: the parts of a whole, or the headings
 * of the page.
 */

// ----------[ Types ]----------

type GroupLine = {
    label: string;
    href?: string;
    icon?: IconName;
    isCurrent?: boolean;
};

// ----------[ Setup ]----------

defineProps<{
    lines: GroupLine[];
    isQuiet?: boolean;
}>();

const emit = defineEmits<{
    choose: [index: number];
}>();
</script>

<template>
    <ul
        class="m-0 mb-2.5 flex list-none flex-col border-b border-line"
        :class="isQuiet ? 'gap-px pb-2.5' : 'pb-1.5'"
        data-contents-group
    >
        <template v-for="(line, index) in lines" :key="index">
            <li>
                <ContentsLink
                    :label="line.label"
                    :href="line.href"
                    :icon="line.icon"
                    :is-strong="line.isCurrent"
                    :is-quiet="isQuiet"
                    @click="emit('choose', index)"
                />
            </li>
        </template>
    </ul>
</template>
