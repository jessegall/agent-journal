<script setup lang="ts">
import { computed } from "vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { AddressStatus } from "@generated/types/journallinks";
import { messageTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";

/**
 * Whether the address works, in its tone: a filled dot for what is settled, a ring for what still needs something, and a
 * turning ring while the tunnel starts.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    state: AddressStatus;
    changedAt: string | null;
    isTemporary: boolean;
}>();

const DISPLAYS: Record<AddressStatus, { tone: string; label: string; isRing?: boolean }> = {
    public: { tone: "text-tone-good", label: translate("journal-links.frontend.address.states.public") },
    "not-public": {
        tone: "text-tone-warn",
        label: translate("journal-links.frontend.address.states.not_public"),
        isRing: true,
    },
    "server-needed": {
        tone: "text-tone-warn",
        label: translate("journal-links.frontend.address.states.server_needed"),
        isRing: true,
    },
    "key-needed": {
        tone: "text-tone-warn",
        label: translate("journal-links.frontend.address.states.key_needed"),
        isRing: true,
    },
    starting: { tone: "text-tone-work", label: translate("journal-links.frontend.address.states.starting") },
    open: { tone: "text-tone-good", label: translate("journal-links.frontend.address.states.open") },
    refused: { tone: "text-danger", label: translate("journal-links.frontend.address.states.refused") },
    stopped: { tone: "text-danger", label: translate("journal-links.frontend.address.states.stopped") },
};

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const isPassing = computed(() => props.state === "open" && props.isTemporary);
const tone = computed(() => (isPassing.value ? "text-tone-warn" : DISPLAYS[props.state].tone));
const isRing = computed(() => isPassing.value || DISPLAYS[props.state].isRing);
const words = computed(() => [DISPLAYS[props.state].label, detail()].filter(Boolean).join(" · "));

// ----------[ Methods ]----------

function detail(): string | null {
    if (isPassing.value) return translate("journal-links.frontend.address.changes");
    if (props.changedAt === null) return null;

    const time = messageTime(props.changedAt, now.value);

    if (props.state === "open") return translate("journal-links.frontend.address.since", { time });

    return props.state === "stopped" ? time : null;
}
</script>

<template>
    <span
        class="inline-flex min-h-5 items-center gap-1.5 text-small tabular-nums"
        :class="tone"
        role="status"
        :data-address-state="state"
    >
        <template v-if="state === 'starting'"><Spinner /></template>
        <template v-else>
            <span
                class="flex-none rounded-full"
                :class="isRing ? 'size-[7px] border-[1.5px] border-current' : 'size-1.5 bg-current'"
                aria-hidden="true"
            />
        </template>
        {{ words }}
    </span>
</template>
