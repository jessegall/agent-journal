<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { useTemplateRef } from "vue";
import type { Method } from "@inertiajs/core";
import { formSendingHooks } from "@/composables/usePageChanges";
import { useRecordProps } from "@/composables/useRecordQuery";
import type { ActionMethod, LayoutMenuData, LayoutMenuItemData } from "@/generated/types/core";
import Menu from "@components/menu/Menu.vue";
import RecordMenuItem from "@components/menu/RecordMenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";

// The method Inertia sends for each method a registered action answers.
const inertiaMethods: Record<ActionMethod, Method> = {
    GET: "get",
    POST: "post",
    PATCH: "patch",
    DELETE: "delete",
};

/**
 * A record's actions menu as the server built it for this actor and record: its groups in order with separators, a page
 * item as a link and an action as a button. The actions button opens it, and openFromContext opens it on a right click;
 * a menu with no item draws nothing.
 */
const props = defineProps<{ menu: LayoutMenuData }>();
const actions = useTemplateRef<InstanceType<typeof Menu>>("actions");
const recordProps = useRecordProps();

function send(item: LayoutMenuItemData): void {
    router.visit(item.href, {
        method: inertiaMethods[item.method],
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
