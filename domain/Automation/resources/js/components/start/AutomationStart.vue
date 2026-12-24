<script setup lang="ts">
import { computed, ref } from "vue";
import type { AutomationExampleData, AutomationStartData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useStartPlace } from "../../composables/useStartPlace";
import { startExample } from "../../openAutomation";
import ExampleCard from "./ExampleCard.vue";
import ExampleTabs from "./ExampleTabs.vue";
import StartBox from "./StartBox.vue";

/**
 * What a new automation starts from: a box to ask an agent in, and the examples, each of which opens a draft of its own.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    start: AutomationStartData;
}>();

// ----------[ State ]----------

const tab = ref(props.start.tabs[0].key);

// ----------[ Composables ]----------

const { place } = useStartPlace(() => props.start.places);

// ----------[ Computed ]----------

const shown = computed(() =>
    props.start.examples.filter((example) => tab.value === "all" || example.tabs.includes(tab.value)),
);

// ----------[ Methods ]----------

function open(example: AutomationExampleData): void {
    if (place.value) startExample({ place: place.value.place, createHref: props.start.createHref }, example.key);
}
</script>

<template>
    <div class="mx-auto flex w-full flex-col" data-automation-start>
        <template v-if="place">
            <StartBox :start="start" />
        </template>
        <template v-else>
            <p class="text-body text-text-3" data-start-no-chat>{{ translate("automation.frontend.start.no_chat") }}</p>
        </template>
        <ExampleTabs v-model="tab" :tabs="start.tabs" class="mt-5 mb-3 -ml-0.5" />
        <div class="@container">
            <div class="grid grid-cols-1 gap-3 @lg:grid-cols-2" data-automation-examples>
                <template v-for="example in shown" :key="example.key">
                    <ExampleCard :example="example" :disabled="!place" @click="open(example)" />
                </template>
            </div>
        </div>
    </div>
</template>
