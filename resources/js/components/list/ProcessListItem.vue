<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import ProcessState from "@components/feedback/ProcessState.vue";
import ListItem from "@components/list/ListItem.vue";
import { useShownPaths } from "@shared/shownPath";
import type { ProcessItemData } from "@/generated/types/core";

/**
 * A process on its line: its name, what it is and how far it is, with Stop beside it. The line opens its output.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ProcessItemData;
    selected?: boolean;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <div class="group/item flex items-center" :class="{ 'pr-4': item.stop }" :data-process="item.id">
        <Link
            :href="item.href"
            class="group/link block min-w-0 flex-1 outline-none"
            preserve-scroll
            preserve-state
        >
            <ListItem variant="panel" opens static :selected="selected" :dim="item.hasEnded">
                <template #title>{{ shown(item.name) }}</template>
                <template #subline>
                    <ProcessState :state="item.state" />
                    <span class="ml-2">{{ item.facts }}</span>
                </template>
            </ListItem>
        </Link>
        <template v-if="item.stop"><PageActionButton :action="item.stop" data-process-stop /></template>
    </div>
</template>
