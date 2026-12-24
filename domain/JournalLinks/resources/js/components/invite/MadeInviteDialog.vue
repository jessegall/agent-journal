<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Field from "@components/form/Field.vue";
import Icon from "@components/icon/Icon.vue";
import type { MadeInviteData } from "@generated/types/journallinks";
import { withdraw } from "@generated/routes/journal-invites";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { useNow } from "@shared/useNow";
import { untilTime } from "../../composables/inviteTime";
import InviteDialogHeader from "./InviteDialogHeader.vue";

/**
 * The link of a new invite, which the journal shows this one time.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    invite: MadeInviteData;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const withdrawal = useForm({});

// ----------[ Composables ]----------

const now = useNow();
const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const rules = computed(
    () => `${translate("journal-links.frontend.invite.rules")} · ${untilTime(props.invite.expiresAt, now.value)}`,
);

const copyIcon = computed(() => (outcome.value === "copied" ? "tick" : "copy"));

// ----------[ Methods ]----------

function takeBack(): void {
    withdrawal.post(withdraw.url({ invite: props.invite.id }), {
        preserveScroll: true,
        onSuccess: () => emit("close"),
    });
}
</script>

<template>
    <Dialog open size="sm" :title="invite.label" data-made-invite @close="emit('close')">
        <template #header>
            <InviteDialogHeader
                icon="link"
                :title="invite.label"
                :note="translate('journal-links.frontend.invite.kind')"
            />
        </template>
        <div class="px-4 pt-3.5 pb-1.5">
            <Field
                :model-value="invite.link"
                :label="translate('journal-links.frontend.invite.link')"
                :hint="rules"
                readonly
                data-made-invite-link
            />
            <template v-if="invite.isTemporary">
                <p class="mt-2 flex items-center gap-1.5 text-small text-tone-warn" data-invite-breaks>
                    <Icon name="warn" :size="13" />
                    {{ translate("journal-links.frontend.invite.breaks") }}
                </p>
            </template>
        </div>
        <template #secondary>
            <GhostButton :pending="withdrawal.processing" @click="takeBack">
                {{ translate("journal-links.frontend.invite.withdraw") }}
            </GhostButton>
        </template>
        <template #footer>
            <GhostButton @click="emit('close')">{{ translate("journal-links.frontend.invite.done") }}</GhostButton>
            <PrimaryButton data-copy-invite @click="copy(invite.link)">
                <Icon :name="copyIcon" :size="14" />
                {{ translate("journal-links.frontend.invite.copy") }}
            </PrimaryButton>
        </template>
    </Dialog>
</template>
