<script setup lang="ts">
import MenuFooter from "@components/menu/MenuFooter.vue";
import { Form } from "@inertiajs/vue3";
import MenuItem from "@components/menu/MenuItem.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * The end of the user menu, where the actor signs out.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
    label: string;
}>();
</script>

<template>
    <MenuFooter>
        <Form :action="href" method="post">
            <MenuItem type="submit">
                <template #leading><Icon name="sign-out" :size="14" /></template>
                {{ label }}
            </MenuItem>
        </Form>
    </MenuFooter>
</template>
