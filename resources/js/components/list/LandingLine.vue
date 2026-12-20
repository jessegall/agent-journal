<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import ListItem from "@components/list/ListItem.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { ReaderLineData } from "@/generated/types/core";

/**
 * One record of a group beside a list: what it is over its line, with a chevron when a click opens it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: ReaderLineData;
}>();

// ----------[ Composables ]----------

const { linkOf } = useHostedActions();

// ----------[ Computed ]----------

const href = computed(() => props.line.href ?? (props.line.action ? linkOf(props.line.action) : undefined));
</script>

<template>
    <component :is="href ? Link : 'div'" :href="href" class="block rounded-field">
        <ListItem variant="two" static :opens="Boolean(href)">
            <template #title>{{ line.text }}</template>
            <template v-if="line.line" #subline>{{ line.line }}</template>
            <template v-if="href" #trail>
                <Icon name="chevron" :size="14" class="text-text-3" />
            </template>
        </ListItem>
    </component>
</template>
