<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { AddressSettingsData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import AddressLine from "./AddressLine.vue";
import TunnelSignIn from "./TunnelSignIn.vue";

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

const changeLabel = computed(() =>
    props.settingsBlock?.signIn ? translate("journal-links.frontend.address.tunnel_changed") : undefined,
);

// ----------[ Methods ]----------

function choose(value: string): void {
    const chosen = props.settingsBlock?.choices.find((candidate) => candidate.value === value);

    if (chosen && !choice.processing) choice.post(chosen.href, { preserveScroll: true });
}
</script>

<template>
    <template v-if="settingsBlock">
        <div class="flex flex-col pb-10" data-address-settings>
            <SettingGroup :title="translate('journal-links.frontend.address.title')">
                <AddressLine :block="settingsBlock" :pending="choice.processing" @open="choose(settingsBlock.chosen)" />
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
                <template v-if="settingsBlock.signIn">
                    <TunnelSignIn :key="settingsBlock.chosen" :sign-in="settingsBlock.signIn" />
                </template>
            </SettingGroup>
        </div>
    </template>
</template>
