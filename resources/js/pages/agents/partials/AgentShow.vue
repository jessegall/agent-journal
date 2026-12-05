<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import ConfirmAction from "@components/dialog/ConfirmAction.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import Reader from "@components/reader/Reader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { pageComponent } from "@layouts/pageComponents";
import DeleteAgentController from "@/actions/App/Http/Controllers/Agents/DeleteAgentController";
import StopAgentController from "@/actions/App/Http/Controllers/Agents/StopAgentController";
import type { AgentPageTargetData, PageComponentData } from "@/generated/types/core";
import { sendPageAction } from "@shared/pageActions";

/**
 * One agent beside the Agents list: its header and its tabs. Each tab is a page of its own at its own address, and the
 * page names the component that fills the space below the tabs, drawn with the page's props.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: AgentPageTargetData; tab: string; tabComponent: PageComponentData }>();
const chosen = ref(props.tab);
const deleting = ref(false);
const stopping = ref(false);
const tabView = computed(() => pageComponent(props.tabComponent));

watch(
    () => props.tab,
    (tab) => (chosen.value = tab),
);

watch(chosen, (key) => {
    const tab = props.target.tabs.find((candidate) => candidate.key === key);

    if (key !== props.tab && tab !== undefined) router.visit(tab.href, { preserveScroll: true });
});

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
        <Tabs v-model="chosen" :tabs="target.tabs" label="Agent">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, target }" />
            </template>
        </Tabs>
    </Reader>
</template>
