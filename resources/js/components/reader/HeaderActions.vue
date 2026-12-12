<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import SplitButton from "@components/button/SplitButton.vue";
import type { PageActionData, PageActionSetData } from "@/generated/types/core";

/**
 * A page header's actions, drawn one way on every page: the secondary actions, then the one primary action with its
 * options behind a caret when it has any, then the menu behind a vertical ellipsis in the corner. An action visits its
 * address, or is handed on to open the dialog it names.
 */
// An empty state's or reader start's one action takes the light call-to-action look.
defineProps<{ actions: PageActionSetData; isCallToAction?: boolean }>();
const emit = defineEmits<{ dialog: [action: PageActionData] }>();

function run(action: PageActionData): void {
    if (action.dialog !== null) emit("dialog", action);
}

/** The props a visit to another page of the same record selects there; a visit elsewhere loads its page whole. */
function selectionOf(action: PageActionData): string[] | undefined {
    return action.only.length > 0 ? action.only : undefined;
}

/** The main half of a split action: a dialog it names, or else its address. */
function runPrimary(action: PageActionData): void {
    if (action.dialog !== null) emit("dialog", action);
    else if (action.href !== null) router.visit(action.href);
}
</script>

<template>
    <template v-for="action in actions.secondary" :key="action.label">
        <Button size="small" variant="bordered" :href="action.href ?? undefined" data-page-action @click="run(action)">
            <template v-if="action.icon"><Icon :name="action.icon" :size="12" /></template>{{ action.label }}
        </Button>
    </template>
    <template v-if="actions.primary && actions.primary.options.length > 0">
        <SplitButton
            :label="actions.primary.label"
            :icon="actions.primary.icon ?? undefined"
            :menu-label="actions.primary.optionsLabel ?? actions.primary.label"
            :is-call-to-action="isCallToAction"
            data-page-primary-options
            @create="runPrimary(actions.primary)"
        >
            <template v-for="option in actions.primary.options" :key="option.label">
                <MenuItem :href="option.href ?? undefined" :only="selectionOf(option)" @click="run(option)">{{
                    option.label
                }}</MenuItem>
            </template>
        </SplitButton>
    </template>
    <template v-else-if="actions.primary">
        <Button
            size="small"
            :variant="isCallToAction ? 'primary' : 'bordered'"
            :href="actions.primary.href ?? undefined"
            data-page-primary
            @click="run(actions.primary)"
        >
            <template v-if="actions.primary.icon"><Icon :name="actions.primary.icon" :size="12" /></template
            >{{ actions.primary.label }}
        </Button>
    </template>
    <template v-if="actions.menu !== undefined">
        <Menu :label="actions.menu.label" data-page-menu>
            <template v-for="action in actions.menu.actions" :key="action.label">
                <MenuItem :href="action.href ?? undefined" :only="selectionOf(action)" @click="run(action)">{{
                    action.label
                }}</MenuItem>
            </template>
        </Menu>
    </template>
</template>
