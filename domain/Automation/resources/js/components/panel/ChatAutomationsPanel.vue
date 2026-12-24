<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatAutomationsData, ChatDraftsData } from "@generated/types/automation";
import type { ChatPanelData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { openAutomationId, startDraft, startExample } from "../../openAutomation";
import AutomationRow from "../chat/AutomationRow.vue";
import DraftItem from "./DraftItem.vue";
import ExampleItem from "./ExampleItem.vue";
import PanelDraft from "./PanelDraft.vue";

/**
 * What the journal does by itself in this chat: its automations and drafts, with a new one below them, and a draft in the
 * place of them all while it is open.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: ChatPanelData;
    automations: ChatAutomationsData;
    drafts: ChatDraftsData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const openDraftId = ref<string | null>(null);
const isStarting = ref(false);

// ----------[ Computed ]----------

const openDraft = computed(() => props.drafts.drafts.find(({ id }) => id === openDraftId.value));
const isEmpty = computed(() => props.automations.items.length + props.drafts.items.length === 0);

// ----------[ Watchers ]----------

watch(
    () => props.drafts.drafts.map(({ id }) => id),
    (now, before) => {
        const started = now.find((id) => !before.includes(id));

        if (!isStarting.value || started === undefined) return;

        isStarting.value = false;
        openDraftId.value = started;
    },
);

// ----------[ Lifecycle ]----------

onUnmounted(() => (openAutomationId.value = null));

// ----------[ Methods ]----------

function toggle(id: string): void {
    openAutomationId.value = openAutomationId.value === id ? null : id;
}

function startFresh(): void {
    isStarting.value = true;
    startDraft(props.drafts);
}

function open(example: string): void {
    isStarting.value = true;
    startExample(props.drafts, example);
}
</script>

<template>
    <template v-if="openDraft">
        <PanelDraft :key="openDraft.id" :draft="openDraft" @back="openDraftId = null" />
    </template>
    <template v-else>
        <div data-chat-automations-list>
            <template v-if="!isEmpty">
                <ul class="m-0 border-b border-line p-0 py-1.5" data-chat-automations>
                    <template v-for="item in drafts.items" :key="item.key">
                        <DraftItem :item="item" @click="openDraftId = item.key" />
                    </template>
                    <template v-for="automation in automations.items" :key="automation.id">
                        <AutomationRow
                            :automation="automation"
                            :can-change="automations.canChange"
                            :is-open="openAutomationId === automation.id"
                            @toggle="toggle(automation.id)"
                        />
                    </template>
                </ul>
            </template>
            <template v-if="automations.canChange">
                <section class="py-3" data-automation-new>
                    <header class="mb-1.5 flex items-center gap-3 px-4">
                        <h2 class="m-0 flex-1 text-body font-medium text-text">
                            {{ translate("automation.frontend.chat.new_title") }}
                        </h2>
                        <SecondaryButton size="touch" data-start-fresh @click="startFresh">
                            {{ translate("automation.frontend.start.fresh") }}
                        </SecondaryButton>
                    </header>
                    <template v-for="example in drafts.examples" :key="example.key">
                        <ExampleItem :example="example" @click="open(example.key)" />
                    </template>
                    <Link
                        :href="drafts.examplesHref"
                        class="mt-1 inline-flex min-h-8 items-center gap-1.5 px-4 text-body text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                    >
                        {{ translate("automation.frontend.start.all_examples") }}
                        <Icon name="chevron" :size="13" />
                    </Link>
                </section>
            </template>
            <template v-else-if="isEmpty">
                <p class="m-0 p-4 text-body text-text-3">{{ panel.emptyNotice.title }}</p>
            </template>
        </div>
    </template>
</template>
