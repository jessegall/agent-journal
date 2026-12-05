<script setup lang="ts">
import { computed } from "vue";
import { useTabPages } from "@shared/tabPages";
import Stack from "@components/layout/Stack.vue";
import ShareButton from "@components/sharing/ShareButton.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { pageComponent } from "@layouts/pageComponents";
import { provideHostProp } from "@shared/hostProp";
import { provideRecordQuery } from "@shared/useRecordQuery";
import type { PageComponentData } from "@shared/CoreTypes";
import type { PlanPageTargetData } from "@generated/types/plans";

/**
 * One plan beside the Plans list: Share, then its tabs. Each tab is a page of its own at its own address, and the page
 * names the component that fills the space below the tabs.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: PlanPageTargetData; tab: string; tabComponent: PageComponentData }>();
const chosen = useTabPages(() => props.tab, () => props.target.tabs);
const tabView = computed(() => pageComponent(props.tabComponent));

// A form drawn on a tab, such as starting or finishing the plan, reloads the plan and the tab it changed.
provideRecordQuery(["target", "outline", "graph"]);
provideHostProp("outline");

</script>

<template>
    <Stack data-plan-detail gap="none">
        <div class="flex justify-end px-5.5 pt-3"><ShareButton :reference="`plan ${target.card.number}`" /></div>
        <Tabs v-model="chosen" :tabs="target.tabs" label="Plan" class="px-5.5">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, target }" />
            </template>
        </Tabs>
    </Stack>
</template>
