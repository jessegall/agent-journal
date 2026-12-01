<script setup lang="ts">
import Avatar from "@library/Avatar";
import MenuItem from "@library/MenuItem";
import { computed } from "vue";
import type { StartDriver } from "../../../composables/useStartDriverChoice";

/**
 * One driver New chat offers for an agent on the machine, which signs in with the machine's own login.
 */
const props = defineProps<{ id: string; driver: StartDriver; checked: boolean }>();
const emit = defineEmits<{ choose: [] }>();
const family = computed(() => props.driver.family);
</script>

<template>
    <MenuItem :id="id" option :checked="checked" :data-agent-driver="family" @click="emit('choose')">
        <template #leading>
            <Avatar :participant="{ kind: 'agent', driver: family }" />
        </template>
        <span class="text-text">{{ driver.label }}</span>
        <span class="text-meta text-text-3">this machine's own login</span>
    </MenuItem>
</template>
