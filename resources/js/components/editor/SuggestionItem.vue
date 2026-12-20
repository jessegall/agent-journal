<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";

/**
 * One suggestion for the text, offered while you type: its name, and the characters that insert it.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    typed?: string;
}>();
</script>

<template>
    <MenuItem option>
        {{ label }}
        <template v-if="typed" #trailing>
            <KeyboardKey decorative>{{ typed }}</KeyboardKey>
        </template>
    </MenuItem>
</template>
