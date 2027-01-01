<script setup lang="ts">
import { computed } from "vue";
import OptionCard from "@components/form/OptionCard.vue";
import SwitchLine from "@components/form/SwitchLine.vue";
import Icon from "@components/icon/Icon.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";

/**
 * What a new guest link gives: reading, the earlier messages or not, for how long, and what that means.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agentName: string | null;
    isTunnel: boolean;
}>();

const minutes = defineModel<string>("minutes", { required: true });
const earlier = defineModel<boolean>("earlier", { required: true });

const DURATIONS = [
    { value: "60", label: translate("journal-links.frontend.guest.hour") },
    { value: "1440", label: translate("journal-links.frontend.guest.day") },
    { value: "10080", label: translate("journal-links.frontend.guest.week") },
    { value: "43200", label: translate("journal-links.frontend.guest.month") },
];

// ----------[ Computed ]----------

const notes = computed(() => {
    const agent = props.agentName;
    const see = agent
        ? translate("journal-links.frontend.guest.see", { agent })
        : translate("journal-links.frontend.guest.see_any");
    const repeat = agent
        ? translate("journal-links.frontend.guest.repeat", { agent })
        : translate("journal-links.frontend.guest.repeat_any");

    return [
        { icon: "eye" as const, text: see },
        ...(props.isTunnel
            ? [{ icon: "server" as const, text: translate("journal-links.frontend.guest.tunnel") }]
            : []),
        { icon: "reply" as const, text: repeat },
    ];
});
</script>

<template>
    <div class="flex flex-col gap-2" data-guest-form>
        <div role="radiogroup" :aria-label="translate('journal-links.frontend.guest.access')">
            <OptionCard
                :title="translate('journal-links.frontend.guest.read_only')"
                :line="translate('journal-links.frontend.guest.read_only_line')"
                is-chosen
                is-tab-stop
            >
                <template #icon><Icon name="eye" /></template>
            </OptionCard>
        </div>
        <SwitchLine v-model="earlier" :label="translate('journal-links.frontend.guest.earlier')" data-guest-earlier />
        <template v-if="earlier">
            <p class="m-0 px-2 text-small text-tone-warn" data-guest-first-reads>
                {{ translate("journal-links.frontend.guest.first_reads") }}
            </p>
        </template>
        <div class="flex flex-wrap items-center justify-between gap-2 px-2">
            <span class="text-field text-text">{{ translate("journal-links.frontend.guest.ends_after") }}</span>
            <SegmentedControl
                v-model="minutes"
                :label="translate('journal-links.frontend.guest.ends_after')"
                :items="DURATIONS"
            />
        </div>
        <ul class="m-0 flex list-none flex-col gap-1.5 border-t border-line px-2 pt-3">
            <template v-for="note in notes" :key="note.text">
                <li class="flex items-center gap-2 text-small text-text-2">
                    <Icon :name="note.icon" :size="14" class="flex-none" />
                    {{ note.text }}
                </li>
            </template>
        </ul>
    </div>
</template>
