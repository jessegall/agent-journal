<script setup lang="ts">
import ListBox from "@components/list/ListBox.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MarkFrame from "@components/icon/MarkFrame.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import type { NewChatFormData, NewChatAccountData } from "@generated/types/chat";

/**
 * The accounts an agent can run on, and the way to add one.
 */

// ----------[ Setup ]----------

defineProps<{
    form: NewChatFormData;
    accountId: string;
}>();

const emit = defineEmits<{
    chooseAccount: [choice: NewChatAccountData];
}>();
</script>

<template>
    <ListBox size="bare" :label="form.agentLabel" class="py-1">
        <template v-for="choice in form.accounts" :key="choice.id">
            <MenuItem
                option
                :checked="choice.id === accountId"
                :data-agent-account="choice.id"
                @click="emit('chooseAccount', choice)"
            >
                <template #leading>
                    <MarkFrame>
                        <DriverMark :mark="choice.mark" :size="11" />
                    </MarkFrame>
                </template>
                <span class="text-text">{{ choice.label }}</span>
                <span class="text-meta text-text-3">{{ choice.mark.label }}</span>
            </MenuItem>
        </template>
        <MenuItem :href="form.addAccountHref" option data-add-account>{{ form.addAccountLabel }}</MenuItem>
    </ListBox>
</template>
