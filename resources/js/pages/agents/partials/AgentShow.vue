<script setup lang="ts">
import RenameDialog from "@components/dialog/RenameDialog.vue";
import { rename } from "@/routes/agents";
import { computed, ref, shallowRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import ConfirmAction from "@components/dialog/ConfirmAction.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import Reader from "@components/reader/Reader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { pageComponent } from "@layouts/pageComponents";
import AgentSheet from "./AgentSheet.vue";
import { router } from "@inertiajs/vue3";
import { agent as agentPage } from "@/routes/agents";
import DeleteAgentController from "@/actions/App/Http/Controllers/Agents/DeleteAgentController";
import StopAgentController from "@/actions/App/Http/Controllers/Agents/StopAgentController";
import type { AgentPageTargetData, AgentSheetData, PageComponentData } from "@/generated/types/core";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";

/**
 * One agent beside the Agents list: its header and its tabs. Each tab is a page of its own at its own address, and the
 * page names the component that fills the space below the tabs, drawn with the page's props. A page with a sheet, such
 * as the agent's terminal, draws it over the page, and closing it goes back to the agent's own address.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{
    target: AgentPageTargetData;
    tab: string;
    tabComponent: PageComponentData;
    sheet: AgentSheetData | null;
}>();
const deleting = useKeyedForm();
const renaming = ref(false);
const stopping = useKeyedForm();
const refusal = ref("");
const unconfirmed = computed(() => [deleting, stopping].find((change) => change.uncertain.value !== undefined));
const tabView = computed(() => pageComponent(props.tabComponent));
const closeRequested = ref(false);
const lastSheet = shallowRef(props.sheet);
const isSheetOpen = computed(() => props.sheet !== null && !closeRequested.value);
const sheetView = computed(() => (lastSheet.value === null ? null : pageComponent(lastSheet.value.component)));

watch(
    [() => props.sheet, isSheetOpen],
    ([sheet, isOpen]) => {
        if (sheet !== null && isOpen) lastSheet.value = sheet;
    },
);

function closeSheet(): void {
    if (!isSheetOpen.value) return;

    closeRequested.value = true;
    const route = agentPage(props.target.id);
    // The agent's own tab is a page of the same record: the visit selects only what that tab sends, and the sheet.
    const sheetTab = props.target.tabs.find((tab) => tab.href === route.url);
    router.visit(route.url, {
        only: sheetTab === undefined ? undefined : [...sheetTab.only, "sheet"],
        preserveScroll: true,
        preserveState: true,
        onFinish: () => (closeRequested.value = false),
    });
}

function clearSheet(): void {
    if (!isSheetOpen.value) lastSheet.value = null;
}

function stopAgent(): void {
    if (stopping.form.processing || unconfirmed.value) return;

    refusal.value = "";
    stopping.send(StopAgentController(props.target.id), {}, newRequestId(), {
        onAccepted: () => (refusal.value = ""),
        onRefused: (reason) => (refusal.value = reason ?? ""),
        onUncertain: () => (refusal.value = "Could not confirm the change to the agent."),
    }, ["layout", "target"]);
}

function deleteAgent(): void {
    if (deleting.form.processing || unconfirmed.value) return;

    refusal.value = "";
    deleting.send(DeleteAgentController(props.target.id), {}, newRequestId(), {
        onAccepted: () => (refusal.value = ""),
        onRefused: (reason) => (refusal.value = reason ?? ""),
        onUncertain: () => (refusal.value = "Could not confirm the change to the agent."),
    }, ["layout", "target"]);
}
</script>

<template>
    <Reader compact :title="target.name" data-agent-reader>
        <template #actions>
            <HeaderActions :actions="target.actions" />
            <Button size="small" variant="bordered" @click="renaming = true">Rename</Button>
            <template v-if="target.liveSessionId !== null">
                <Button size="small" variant="bordered" :disabled="stopping.form.processing" data-stop-agent @click="stopAgent">Stop</Button>
            </template>
            <span data-delete-agent>
                <ConfirmAction
                    label="Delete agent"
                    :question="`Delete ${target.name}? It stops and leaves the list; its history stays.`"
                    confirm-label="Delete"
                    :pending="deleting.form.processing"
                    @confirm="deleteAgent"
                />
            </span>
        </template>
        <p v-if="refusal" role="alert" class="text-small text-danger">{{ unconfirmed?.form.errors.command ?? refusal }}</p>
        <Button v-if="unconfirmed" size="small" variant="bordered" :pending="unconfirmed.checkingReceipt.value" @click="unconfirmed.retry">
            Check agent change
        </Button>
        <Tabs :model-value="tab" :tabs="target.tabs" label="Agent">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, target }" />
            </template>
        </Tabs>
    </Reader>
    <RenameDialog v-if="renaming" :open="true" title="Rename agent" :name="target.name"
        :url="rename.url(target.id)" :maximum="80" @close="renaming = false" />
    <template v-if="lastSheet && sheetView">
        <AgentSheet
            :label="`${lastSheet.label} of ${target.name}`"
            :is-open="isSheetOpen"
            @close="closeSheet"
            @closed="clearSheet"
        >
            <component :is="sheetView" v-bind="{ ...$attrs, agentId: target.id }" @close="closeSheet" />
        </AgentSheet>
    </template>
</template>
