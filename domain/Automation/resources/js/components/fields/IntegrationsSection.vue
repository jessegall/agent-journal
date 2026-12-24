<script setup lang="ts">
import { computed } from "vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import type {
    AutomationIntegrationData,
    ChangePermission,
    ChatAutomationChoicesData,
} from "@generated/types/automation";
import { translate } from "@shared/translate";
import type { IntegrationsChange } from "../../composables/draftFields";
import FieldSection from "./FieldSection.vue";
import IntegrationItem from "./IntegrationItem.vue";
import IntegrationsMenu from "./IntegrationsMenu.vue";

/**
 * The integrations an automation uses, how far each is and how its changes are allowed, with a menu that adds and takes
 * away.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    integrations: AutomationIntegrationData[];
    choices: ChatAutomationChoicesData;
    isMarked?: boolean;
    isWriting?: boolean;
}>();

const emit = defineEmits<{
    change: [integrations: IntegrationsChange];
}>();

// ----------[ Computed ]----------

const used = computed(() => new Set(props.integrations.flatMap(({ key, reference }) => [key, reference])));

// ----------[ Methods ]----------

function toggle(reference: string): void {
    const uses = props.integrations.find((one) => one.key === reference || one.reference === reference);

    emit("change", uses === undefined ? { [reference]: {} } : { [uses.key]: null });
}

function allow(key: string, changes: ChangePermission): void {
    emit("change", { [key]: { changes } });
}
</script>

<template>
    <FieldSection :title="translate('automation.frontend.page.integrations')" :is-marked="isMarked" data-integrations>
        <template #side>
            <slot name="side" />
            <IntegrationsMenu :choices="choices" :used="used" @toggle="toggle" />
        </template>
        <template v-if="integrations.length === 0 && isWriting">
            <div class="flex items-center gap-3 p-3.5" data-integrations-waiting>
                <SkeletonBar class="size-8! flex-none rounded-control" />
                <div class="flex flex-1 flex-col gap-2">
                    <SkeletonBar class="w-30" />
                    <SkeletonBar class="w-19" />
                </div>
            </div>
        </template>
        <template v-else-if="integrations.length === 0">
            <p class="m-0 p-3.5 text-body text-text-3">
                {{ translate("automation.frontend.draft.no_integrations") }}
            </p>
        </template>
        <template v-for="integration in integrations" :key="integration.key">
            <IntegrationItem
                :integration="integration"
                class="not-first:border-t not-first:border-line"
                @allow="allow(integration.key, $event)"
                @remove="toggle(integration.key)"
            />
        </template>
    </FieldSection>
</template>
