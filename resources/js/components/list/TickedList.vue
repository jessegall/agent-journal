<script setup lang="ts">
import NameBlock from "@components/text/NameBlock.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A boxed list of names that are done, each with a tick and, where it has one, an icon before it and a line under it;
 * one that is still waited for turns a spinner in place of the tick.
 */

// ----------[ Setup ]----------

defineProps<{
    items: { name: string; line?: string; icon?: IconName; isWaiting?: boolean }[];
}>();
</script>

<template>
    <ul
        class="m-0 flex w-full list-none flex-col divide-y divide-border rounded-card border border-border p-0"
        data-ticked-list
    >
        <template v-for="(item, index) in items" :key="`${index}-${item.name}`">
            <li class="flex items-center gap-2.5 px-3 py-2.5 text-field text-text">
                <template v-if="item.icon">
                    <IconTile :icon="item.icon" />
                </template>
                <NameBlock>
                    <template #title>{{ item.name }}</template>
                    <template v-if="item.line" #subline>{{ item.line }}</template>
                </NameBlock>
                <template v-if="item.isWaiting">
                    <Spinner />
                </template>
                <template v-else>
                    <span class="text-tone-good"><Icon name="tick" :size="14" /></span>
                </template>
            </li>
        </template>
    </ul>
</template>
