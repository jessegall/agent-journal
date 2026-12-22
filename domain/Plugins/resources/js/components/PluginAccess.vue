<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import QuietSelect from "@components/form/QuietSelect.vue";
import Toggle from "@components/form/Toggle.vue";
import type { ProjectPluginAccessFormData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * Who may update the plugin of a project, and the checkout its checks and skills count for.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    access: ProjectPluginAccessFormData;
}>();

const STAY = { preserveScroll: true, preserveState: true };

// ----------[ Computed ]----------

const checkouts = computed(() => props.access.checkouts.map(({ id, label }) => ({ value: id, label })));
const checkout = computed(() => checkouts.value.find(({ value }) => value === props.access.checkoutId)?.label);

// ----------[ Methods ]----------

function allow(managersMayUpdate: boolean): void {
    if (props.access.accessHref) router.post(props.access.accessHref, { managersMayUpdate }, STAY);
}

function choose(checkoutId: string): void {
    if (props.access.checkoutHref) router.post(props.access.checkoutHref, { checkout: checkoutId }, STAY);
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
                            :model-value="access.checkoutId ?? ''"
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
