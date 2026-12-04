<script setup lang="ts">
import FieldError from "@components/form/FieldError.vue";
import Stack from "@components/layout/Stack.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemSub from "@components/menu/MenuItemSub.vue";
import { agentDispatch } from "@generated/routes/chat";
import type { AgentOptionData } from "@generated/types/chat";
import { router } from "@inertiajs/vue3";
import { newRequestId } from "@shared/requestId";
import { ref } from "vue";

/**
 * The agent's two dispatch rights in its menu, for the owner: journal subagents, and its driver's own, which is off
 * while the first is. Each is a switch in the menu that sends its new value; the chat reads the committed one back.
 */
const props = defineProps<{ agent: AgentOptionData }>();

type DispatchSetting = "journal" | "native";

const pending = ref<DispatchSetting | null>(null);
const refusal = ref<string | null>(null);

function toggle(setting: DispatchSetting, isEnabled: boolean): void {
    pending.value = setting;
    refusal.value = null;
    router.post(
        agentDispatch().url,
        { agentId: props.agent.id, setting, isEnabled },
        {
            preserveScroll: true,
            preserveState: true,
            headers: { "Idempotency-Key": newRequestId() },
            onError: (errors) => (refusal.value = Object.values(errors)[0] ?? null),
            onFinish: () => (pending.value = null),
        },
    );
}
</script>

<template>
    <MenuGroup label="Subagents">
        <Stack gap="none">
            <MenuItem
                :checked="agent.canDispatch"
                switch
                :pending="pending === 'journal'"
                data-dispatch-journal
                @click="toggle('journal', !agent.canDispatch)"
            >
                Can dispatch subagents
                <MenuItemSub>Start journal agents to share its work</MenuItemSub>
            </MenuItem>
            <MenuItem
                :checked="agent.canDispatchNative"
                switch
                :pending="pending === 'native'"
                :disabled="!agent.canDispatch"
                data-dispatch-native
                @click="toggle('native', !agent.canDispatchNative)"
            >
                Can use its driver's own subagents
                <MenuItemSub>Only while it can dispatch subagents</MenuItemSub>
            </MenuItem>
            <template v-if="refusal !== null">
                <FieldError>{{ refusal }}</FieldError>
            </template>
        </Stack>
    </MenuGroup>
</template>
