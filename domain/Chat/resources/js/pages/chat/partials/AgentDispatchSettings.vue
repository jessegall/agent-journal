<script setup lang="ts">
import FieldError from "@components/form/FieldError.vue";
import Stack from "@components/layout/Stack.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemSub from "@components/menu/MenuItemSub.vue";
import { agentDispatch } from "@generated/routes/chat";
import type { AgentOptionData } from "@generated/types/chat";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { computed, ref } from "vue";

/**
 * The agent's two dispatch rights in its menu, for the owner: journal subagents, and its driver's own, which is off
 * while the first is. Each is a switch in the menu that sends its new value; the chat reads the committed one back.
 */
const props = defineProps<{ agent: AgentOptionData }>();

type DispatchSetting = "journal" | "native";

const journal = useKeyedForm();
const native = useKeyedForm();
const notice = ref("");
const unconfirmed = computed(() => [journal, native].find((change) => change.uncertain.value !== undefined));
const refusal = computed(() => Object.values(journal.form.errors)[0] ?? Object.values(native.form.errors)[0] ?? notice.value);

function toggle(setting: DispatchSetting, isEnabled: boolean): void {
    const change = setting === "journal" ? journal : native;
    if (journal.form.processing || native.form.processing || unconfirmed.value) return;

    notice.value = "";
    change.send(agentDispatch(), { agentId: props.agent.id, setting, isEnabled }, newRequestId(), {
        onAccepted: () => (notice.value = ""),
        onUncertain: () => (notice.value = "Could not confirm the change to dispatch."),
    });
}
</script>

<template>
    <MenuGroup label="Subagents">
        <Stack gap="none">
            <MenuItem
                :checked="agent.canDispatch"
                switch
                :pending="journal.form.processing"
                data-dispatch-journal
                @click="toggle('journal', !agent.canDispatch)"
            >
                Can dispatch subagents
                <MenuItemSub>Start journal agents to share its work</MenuItemSub>
            </MenuItem>
            <MenuItem
                :checked="agent.canDispatchNative"
                switch
                :pending="native.form.processing"
                :disabled="!agent.canDispatch"
                data-dispatch-native
                @click="toggle('native', !agent.canDispatchNative)"
            >
                Can use its driver's own subagents
                <MenuItemSub>Only while it can dispatch subagents</MenuItemSub>
            </MenuItem>
            <MenuItem v-if="unconfirmed" :pending="unconfirmed.checkingReceipt.value" @click="unconfirmed.retry">
                Check dispatch change
            </MenuItem>
            <template v-if="refusal">
                <FieldError>{{ refusal }}</FieldError>
            </template>
        </Stack>
    </MenuGroup>
</template>
