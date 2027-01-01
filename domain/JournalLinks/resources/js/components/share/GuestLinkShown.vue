<script setup lang="ts">
import { computed } from "vue";
import Input from "@components/form/Input.vue";
import { shortMoment } from "@shared/format";
import { translate } from "@shared/translate";
import type { MadeGuestLink } from "../../composables/useGuestLink";

/**
 * A guest link that was just made: the one time it can be copied, and what it gives.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    made: MadeGuestLink;
}>();

const DURATIONS: Record<number, string> = {
    60: translate("journal-links.frontend.guest.hour"),
    1440: translate("journal-links.frontend.guest.day"),
    10080: translate("journal-links.frontend.guest.week"),
    43200: translate("journal-links.frontend.guest.month"),
};

// ----------[ Computed ]----------

const facts = computed(() => [
    {
        label: translate("journal-links.frontend.guest.access"),
        value: translate("journal-links.frontend.guest.read_only"),
    },
    {
        label: translate("journal-links.frontend.guest.messages"),
        value: props.made.earlier
            ? translate("journal-links.frontend.guest.messages_all")
            : translate("journal-links.frontend.guest.messages_new"),
    },
    {
        label: translate("journal-links.frontend.guest.join_by"),
        value: shortMoment(new Date(props.made.madeAt + props.made.minutes * 60000).toISOString(), new Date()),
    },
    {
        label: translate("journal-links.frontend.guest.ends"),
        value: translate("journal-links.frontend.guest.after", { duration: DURATIONS[props.made.minutes] }),
    },
]);
</script>

<template>
    <div class="flex flex-col gap-3" data-guest-link>
        <Input
            :model-value="made.link"
            readonly
            autocomplete="off"
            :aria-label="translate('journal-links.frontend.guest.copy')"
            data-guest-link-text
            @focus="(event: FocusEvent) => (event.target as HTMLInputElement).select()"
        />
        <p class="m-0 text-small text-text-3">{{ translate("journal-links.frontend.guest.once") }}</p>
        <dl class="m-0 grid grid-cols-[7rem_1fr] gap-y-1.5 text-field">
            <template v-for="fact in facts" :key="fact.label">
                <dt class="text-text-3">{{ fact.label }}</dt>
                <dd class="m-0 text-text">{{ fact.value }}</dd>
            </template>
        </dl>
    </div>
</template>
