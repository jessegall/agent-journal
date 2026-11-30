<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@library/Button";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { isComponentNode } from "@/components/ComponentView/componentNode";
import { closeInspector } from "@/framework/inspectorLink";
import { provideHostProp } from "@/framework/hostProp";
import { provideWindowKey } from "@/framework/useWindowQuery";
import { slotHostIdentity, windowFields } from "@/framework/windowState";
import { useWindowProps } from "@/composables/useWindowProps";
import ResultView from "./ResultView.vue";
import WindowHost from "./WindowHost.vue";

const page = usePage<{ inspectorSections?: string[] }>();
const identity = computed(() => slotHostIdentity("inspector"));
const isOpen = computed(() => windowFields("inspector").page !== undefined);
const { result, keptData, retry } = useWindowProps("inspector", () => false);
provideHostProp("inspector");
provideWindowKey("inspector");
</script>

<template>
    <aside
        v-if="isOpen"
        aria-label="Record inspector"
        class="flex min-h-0 w-full flex-col overflow-y-auto border-l border-border sm:max-w-xl"
    >
        <div class="flex justify-end px-3 py-2">
            <Button size="small" variant="bordered" @click="closeInspector">Close inspector</Button>
        </div>
        <ResultView :result="result" :kept-data="keptData" subject="record" placement="pane" @retry="retry" @close="closeInspector">
            <template #content="{ data }">
                <ComponentView v-if="isComponentNode(data)" :key="identity" :node="data" />
                <WindowHost
                    v-for="section in page.props.inspectorSections"
                    :key="`${identity}:${section}`"
                    :prop-name="section"
                />
            </template>
        </ResultView>
    </aside>
</template>
