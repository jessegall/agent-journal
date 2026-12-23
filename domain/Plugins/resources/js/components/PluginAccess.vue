<script setup lang="ts">
import { computed } from "vue";
import QuietSelect from "@components/form/QuietSelect.vue";
import Toggle from "@components/form/Toggle.vue";
import type { ProjectPluginAccessFormData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";
import { usePluginSend } from "../composables/pluginSend";

/**
 * Who may update the plugin of a project, and the checkout its checks and skills count for.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    access: ProjectPluginAccessFormData;
}>();

// ----------[ Composables ]----------

const send = usePluginSend();

// ----------[ Computed ]----------

const checkouts = computed(() => props.access.checkouts.map(({ id, label }) => ({ value: id ?? "", label })));
const chosen = computed(() => props.access.checkoutId ?? "");
const checkout = computed(() => checkouts.value.find(({ value }) => value === chosen.value)?.label);

// ----------[ Methods ]----------

function allow(managersMayUpdate: boolean): void {
    if (props.access.accessHref) send(props.access.accessHref, { managersMayUpdate });
}

function choose(checkoutId: string): void {
    if (props.access.checkoutHref) send(props.access.checkoutHref, { checkoutId });
}
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_access.title')">
        <div class="divide-y divide-line text-field text-text">
            <div class="flex min-h-11.5 items-center gap-3">
                <span class="min-w-0 flex-1">{{ translate("plugins.frontend.plugin_access.owner_may_update") }}</span>
                <Toggle
                    :label="translate('plugins.frontend.plugin_access.owner_may_update')"
                    :model-value="access.managersMayUpdate"
                    :disabled="!access.accessHref"
                    data-plugin-access
                    @update:model-value="allow"
                />
            </div>
            <template v-if="checkout">
                <div class="flex min-h-11.5 items-center gap-3">
                    <span class="min-w-0 flex-1">{{ translate("plugins.frontend.plugin_access.checkout") }}</span>
                    <template v-if="access.checkoutHref">
                        <QuietSelect
                            :label="translate('plugins.frontend.plugin_access.checkout')"
                            :options="checkouts"
                            :model-value="chosen"
                            @update:model-value="choose"
                        />
                    </template>
                    <template v-else>
                        <span class="truncate text-text-3">{{ checkout }}</span>
                    </template>
                </div>
            </template>
        </div>
    </PluginSection>
</template>
