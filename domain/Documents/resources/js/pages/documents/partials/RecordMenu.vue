<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { useTemplateRef } from "vue";
import { formSendingHooks } from "@shared/usePageChanges";
import { useRecordProps } from "@shared/useRecordQuery";
import type { LayoutMenuData, MenuRouteData } from "@shared/CoreTypes";
import { inertiaMethodOf } from "@shared/pageActions";
import Menu from "@components/menu/Menu.vue";
import RecordMenuItem from "./RecordMenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";

/**
 * A record's actions menu as the server built it for this actor and record: its groups in order with separators, a page
 * item as a link and an action as a button. The actions button opens it, and openFromContext opens it on a right click;
 * a menu with no item draws nothing.
 */
const props = defineProps<{ menu: LayoutMenuData }>();
const actions = useTemplateRef<InstanceType<typeof Menu>>("actions");
const recordProps = useRecordProps();

function send(route: MenuRouteData): void {
    router.visit(route.href, {
        method: inertiaMethodOf(route.method),
        only: recordProps,
        preserveState: true,
        preserveScroll: true,
        ...formSendingHooks(),
    });
}

function openFromContext(): void {
    if (props.menu.groups.length === 0) {
        return;
    }

    actions.value?.open();
}

defineExpose({ openFromContext });
</script>

<template>
    <template v-if="menu.groups.length > 0">
        <Menu ref="actions" :label="menu.label">
            <template v-for="(group, index) in menu.groups" :key="group.key">
                <template v-if="index > 0">
                    <MenuSeparator />
                </template>
                <div role="group" class="flex flex-col">
                    <template v-for="item in group.items" :key="item.key">
                        <RecordMenuItem :item="item" @send="send" />
                    </template>
                </div>
            </template>
        </Menu>
    </template>
</template>
