<script setup lang="ts">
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
import { sendPageAction } from "@shared/pageActions";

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
const deleting = ref(false);
const stopping = ref(false);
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
    router.visit(route.url, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => (closeRequested.value = false),
    });
}

function clearSheet(): void {
    if (!isSheetOpen.value) lastSheet.value = null;
}

function stopAgent(): void {
    stopping.value = true;
    const route = StopAgentController(props.target.id);

    sendPageAction(route, {}, { only: ["layout", "target"], onFinish: () => (stopping.value = false) });
}

function deleteAgent(): void {
    deleting.value = true;
    const route = DeleteAgentController(props.target.id);

    sendPageAction(route, {}, { only: ["layout", "target"], onFinish: () => (deleting.value = false) });
}
</script>

<template>
    <Reader compact :title="target.name" data-agent-reader>
        <template #actions>
            <HeaderActions :actions="target.actions" />
            <template v-if="target.liveSessionId !== null">
                <Button size="small" variant="bordered" :disabled="stopping" data-stop-agent @click="stopAgent">Stop</Button>
            </template>
            <span data-delete-agent>
                <ConfirmAction
                    label="Delete agent"
                    :question="`Delete ${target.name}? It stops and leaves the list; its history stays.`"
                    confirm-label="Delete"
                    :pending="deleting"
                    @confirm="deleteAgent"
                />
            </span>
        </template>
        <Tabs :model-value="tab" :tabs="target.tabs" label="Agent">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, target }" />
            </template>
        </Tabs>
    </Reader>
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
