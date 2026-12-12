<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import type { SetupListItemData, SetupRunActionData } from "@generated/types/core";

/**
 * One setup in the setups list: its title, how far the viewer came, and its actions, a visit or a change posted to
 * the run.
 */
defineProps<{ item: SetupListItemData }>();

function run(action: SetupRunActionData): void {
    if (action.change === null) {
        router.visit(action.href);

        return;
    }

    router.post(action.href, { change: action.change });
}
</script>

<template>
    <ListPageItem :item="item">
        <template #trail>
            <span class="flex items-center gap-1.5" data-setup-actions>
                <template v-for="action in item.actions" :key="action.label">
                    <Button variant="bordered" size="sm" @click.stop.prevent="run(action)">{{ action.label }}</Button>
                </template>
            </span>
        </template>
    </ListPageItem>
</template>
