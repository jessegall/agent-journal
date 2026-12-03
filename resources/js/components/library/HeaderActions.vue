<script setup lang="ts">
import Button from "./Button.vue";
import Icon from "./Icon.vue";
import Menu from "./Menu.vue";
import MenuItem from "./MenuItem.vue";
import type { PageActionSet } from "./listPage";

/**
 * A page header's actions, drawn one way on every page: the secondary actions, then the one primary action with its
 * options behind a caret when it has any, then the menu behind a vertical ellipsis in the corner.
 */
defineProps<{ actions: PageActionSet }>();
</script>

<template>
    <template v-for="action in actions.secondary ?? []" :key="action.label">
        <Button size="small" variant="bordered" :href="action.href" data-page-action @click="action.run?.()">
            <template v-if="action.icon"><Icon :name="action.icon" :size="12" /></template>{{ action.label }}
        </Button>
    </template>
    <template v-if="actions.primary">
        <Button size="small" variant="bordered" :href="actions.primary.href" data-page-primary @click="actions.primary.run?.()">
            <template v-if="actions.primary.icon"><Icon :name="actions.primary.icon" :size="12" /></template>{{ actions.primary.label }}
        </Button>
        <template v-if="(actions.primary.options ?? []).length > 0">
            <Menu :label="`Ways to ${actions.primary.label.toLowerCase()}`" data-page-primary-options>
                <template #trigger><Icon name="caret" :size="12" /></template>
                <template v-for="option in actions.primary.options" :key="option.label">
                    <MenuItem :href="option.href" @click="option.run?.()">{{ option.label }}</MenuItem>
                </template>
            </Menu>
        </template>
    </template>
    <template v-if="(actions.menu ?? []).length > 0">
        <Menu label="More actions" data-page-menu>
            <template v-for="action in actions.menu" :key="action.label">
                <MenuItem :href="action.href" @click="action.run?.()">{{ action.label }}</MenuItem>
            </template>
        </Menu>
    </template>
</template>
