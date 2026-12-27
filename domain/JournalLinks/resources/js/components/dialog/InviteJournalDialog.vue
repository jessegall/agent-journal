<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import Field from "@components/form/Field.vue";
import { createJournalInviteLimits } from "@generated/types/journallinks";
import type { InviteJournalContentData, MadeInviteData } from "@generated/types/journallinks";
import { store } from "@generated/routes/journal-invites";
import { translate } from "@shared/translate";
import { rememberInvite } from "../../composables/waitingInvite";
import { madeInviteIn } from "../../composables/flashedInvites";
import InviteDialogHeader from "../invite/InviteDialogHeader.vue";
import MadeInviteDialog from "../invite/MadeInviteDialog.vue";
import NoPublicAddress from "../invite/NoPublicAddress.vue";
import OpenInvites from "../invite/OpenInvites.vue";

/**
 * Invites another journal to a new chat. The invite is made with the name of the chat, and its link is shown once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: InviteJournalContentData;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const made = ref<MadeInviteData | null>(null);

const form = useForm({
    label: "",
});

// ----------[ Watchers ]----------

watch(() => props.content?.label, takeLabel, { immediate: true });

// ----------[ Methods ]----------

function takeLabel(label: string | null | undefined): void {
    if (form.label === "" && label) form.label = label;
}

function send(): void {
    if (form.label.trim() === "") return;

    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: (page) => (made.value = madeInviteIn(page.flash)),
    });
}
</script>

<template>
    <template v-if="made">
        <MadeInviteDialog :invite="made" @close="emit('close')" />
    </template>
    <template v-else-if="content">
        <Dialog open size="sm" :title="content.title" data-invite-journal @close="emit('close')">
            <template #header><InviteDialogHeader icon="userplus" :title="content.title" /></template>
            <template v-if="content.isPublic">
                <form class="flex flex-col gap-3.5 px-4 pt-3.5 pb-1.5" @submit.prevent="send">
                    <Field
                        v-model="form.label"
                        :label="translate('journal-links.frontend.invite.label')"
                        :error="form.errors.label"
                        :maxlength="createJournalInviteLimits.label"
                    />
                    <template v-if="content.invites.length > 0">
                        <OpenInvites :invites="content.invites" />
                    </template>
                </form>
            </template>
            <template v-else>
                <div class="px-4 pt-3.5 pb-1.5"><NoPublicAddress :address="content.address" /></div>
            </template>
            <template #footer>
                <template v-if="content.isPublic">
                    <GhostButton @click="emit('close')">{{ translate("core.frontend.words.cancel") }}</GhostButton>
                    <PrimaryButton
                        :disabled="form.label.trim() === ''"
                        :pending="form.processing"
                        data-invite-send
                        @click="send"
                    >
                        {{ translate("journal-links.frontend.invite.send") }}
                    </PrimaryButton>
                </template>
                <template v-else-if="content.settingsHref">
                    <GhostButton @click="emit('close')">{{ translate("core.frontend.words.close") }}</GhostButton>
                    <PrimaryButton :href="content.settingsHref" data-set-up-tunnel @click="rememberInvite">
                        {{ translate("journal-links.frontend.invite.tunnel") }}
                    </PrimaryButton>
                </template>
                <template v-else>
                    <SecondaryButton @click="emit('close')">
                        {{ translate("core.frontend.words.close") }}
                    </SecondaryButton>
                </template>
            </template>
        </Dialog>
    </template>
    <template v-else><OpenedDialog size="sm" body-height="short" /></template>
</template>
