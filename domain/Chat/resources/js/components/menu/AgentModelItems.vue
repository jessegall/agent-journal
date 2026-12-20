<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";
import type { AgentAccountChoiceData, AgentChoiceData } from "@generated/types/chat";

/**
 * The models of one account, with a tick at the one in use.
 */

// ----------[ Setup ]----------

defineProps<{
    account: AgentAccountChoiceData;
    models: AgentChoiceData[];
    chosen: { account: string; model: string };
}>();

const emit = defineEmits<{
    choose: [account: string, model: string];
}>();
</script>

<template>
    <template v-for="model in models" :key="model.key">
        <MenuItem
            radio
            :checked="account.id === chosen.account && model.key === chosen.model"
            @click="emit('choose', account.id, model.key)"
        >
            {{ model.label }}
        </MenuItem>
    </template>
</template>
