<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SplitButton from "@components/button/SplitButton.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import { useHostedActions } from "@/composables/usePageActions";
import type { PageActionSetData } from "@/generated/types/core";

/**
 * A page header's actions, drawn one way on every page: the secondary actions, then the one primary action with its
 * options behind a caret when it has any, then the menu behind a vertical ellipsis in the corner.
 */
// An empty state's or reader start's one action takes the light call-to-action look.
defineProps<{ actions: PageActionSetData; isCallToAction?: boolean }>();

const { choose } = useHostedActions();
</script>

<template>
    <template v-for="action in actions.secondary" :key="action.label">
        <PageActionButton :action="action" data-page-action />
    </template>
    <template v-if="actions.primary && actions.primary.options.length > 0">
        <SplitButton
            :label="actions.primary.label"
            :icon="actions.primary.icon ?? undefined"
            :menu-label="actions.primary.optionsLabel ?? actions.primary.label"
            :is-call-to-action="isCallToAction"
            data-page-primary-options
            @create="choose(actions.primary)"
        >
            <template v-for="option in actions.primary.options" :key="option.label">
                <PageActionMenuItem :action="option" />
            </template>
        </SplitButton>
    </template>
    <template v-else-if="actions.primary">
        <PageActionButton
            :action="actions.primary"
            :variant="isCallToAction ? 'primary' : 'bordered'"
            data-page-primary
        />
    </template>
    <template v-if="actions.menu !== undefined">
        <Menu :label="actions.menu.label" data-page-menu>
            <template v-for="action in actions.menu.actions" :key="action.label">
                <PageActionMenuItem :action="action" />
            </template>
        </Menu>
    </template>
</template>
