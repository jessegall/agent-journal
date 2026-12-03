<script setup lang="ts">
import Avatar from "./Avatar.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { computed } from "vue";
import type { StartAccount } from "../../../composables/useStartDriverChoice";

/**
 * One signed-in account New chat offers: its label, its driver, and whether new agents start on it by default.
 */
const props = defineProps<{ id: string; entry: StartAccount; checked: boolean }>();
const emit = defineEmits<{ choose: [] }>();
const account = computed(() => props.entry.account);
const driver = computed(() => props.entry.driver);
</script>

<template>
    <MenuItem :id="id" option :checked="checked" :data-agent-account="account.id" @click="emit('choose')">
        <template #leading>
            <Avatar :participant="{ kind: 'agent', driver: driver.family }" />
        </template>
        <span class="text-text">{{ account.label }}</span>
        <span class="text-meta text-text-3">{{ driver.label }}{{ account.isStartDefault ? " · default" : "" }}</span>
    </MenuItem>
</template>
