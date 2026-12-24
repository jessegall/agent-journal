<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import CopyButton from "@components/button/CopyButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { AddressSettingsData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import AddressStatus from "./AddressStatus.vue";
import TunnelAccess from "./TunnelAccess.vue";

/**
 * Where other journals reach this one: its address with how that is now, the tunnel that leads there, and what the
 * tunnel is opened with. Choosing another tunnel opens it at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    settingsBlock?: AddressSettingsData | null;
}>();

// ----------[ State ]----------

const choice = useForm({});

// ----------[ Computed ]----------

const isReached = computed(() => props.settingsBlock?.state === "public" || props.settingsBlock?.state === "open");

const changeLabel = computed(() =>
    props.settingsBlock?.access ? translate("journal-links.frontend.address.tunnel_changed") : undefined,
);

// ----------[ Methods ]----------

function choose(value: string): void {
    const chosen = props.settingsBlock?.choices.find((candidate) => candidate.value === value);

    if (chosen && !choice.processing) choice.post(chosen.href, { preserveScroll: true });
}
</script>

<template>
    <template v-if="settingsBlock">
        <div class="flex max-w-190 flex-col px-4 pb-10 @2xl/page:px-8" data-address-settings>
            <SettingGroup :title="translate('journal-links.frontend.address.title')">
                <SettingItem :title="translate('journal-links.frontend.address.reached')" stacks>
                    <div class="flex min-w-0 flex-col gap-1 @2xl/page:items-end">
                        <span class="flex max-w-full items-center gap-1">
                            <span class="min-w-0 truncate text-field text-text" data-address>
                                {{ settingsBlock.address }}
                            </span>
                            <template v-if="isReached"><CopyButton :text="settingsBlock.address" /></template>
                        </span>
                        <span class="flex items-center gap-2">
                            <AddressStatus
                                :state="settingsBlock.state"
                                :changed-at="settingsBlock.changedAt"
                                :may-change="settingsBlock.mayChange"
                            />
                            <template v-if="settingsBlock.state === 'stopped'">
                                <SecondaryButton
                                    size="small"
                                    :pending="choice.processing"
                                    data-open-again
                                    @click="choose(settingsBlock.chosen)"
                                >
                                    {{ translate("journal-links.frontend.address.again") }}
                                </SecondaryButton>
                            </template>
                        </span>
                    </div>
                </SettingItem>
                <SettingItem
                    :title="translate('journal-links.frontend.address.tunnel')"
                    :hint="translate('journal-links.frontend.address.tunnel_hint')"
                    :change-label="changeLabel"
                    stacks
                >
                    <SegmentedControl
                        class="w-full"
                        :label="translate('journal-links.frontend.address.tunnel')"
                        :items="settingsBlock.choices"
                        :model-value="settingsBlock.chosen"
                        fills
                        @update:model-value="choose"
                    />
                </SettingItem>
                <template v-if="settingsBlock.access">
                    <TunnelAccess :key="settingsBlock.chosen" :access="settingsBlock.access" />
                </template>
            </SettingGroup>
        </div>
    </template>
</template>
