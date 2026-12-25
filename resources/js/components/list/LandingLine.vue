<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import ListItem from "@components/list/ListItem.vue";
import { useHostedActions } from "@shared/usePageActions";
import { timeAgo } from "@shared/format";
import type { ReaderLineData } from "@/generated/types/core";

/**
 * One record of a group beside a list: what it is over its line and its time, with a chevron when a click opens it, or the button of what else can be
 * done with it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: ReaderLineData;
}>();

// ----------[ Composables ]----------

const { linkOf } = useHostedActions();

// ----------[ Computed ]----------

const lineUnder = computed(() =>
    [props.line.line, props.line.time ? timeAgo(props.line.time, new Date()) : ""].filter(Boolean).join(" · "),
);

const href = computed(() => props.line.href ?? (props.line.action ? linkOf(props.line.action) : undefined));
</script>

<template>
    <component :is="href ? Link : 'div'" :href="href" class="block rounded-field">
        <ListItem variant="two" static :opens="Boolean(href)">
            <template #title>{{ line.text }}</template>
            <template v-if="lineUnder" #subline>{{ lineUnder }}</template>
            <template v-if="href" #trail>
                <Icon name="chevron" :size="14" class="text-text-3" />
            </template>
            <template v-else-if="line.action" #trail>
                <PageActionButton :action="line.action" is-outlined />
            </template>
        </ListItem>
    </component>
</template>
