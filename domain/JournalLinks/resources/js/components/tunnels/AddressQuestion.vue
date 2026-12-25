<script setup lang="ts">
import { computed } from "vue";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import type { AddressQuestionData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import AddressedChats from "./AddressedChats.vue";

/**
 * The last check before the address changes or closes: which chats and invites that ends or stops, and which go on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    open: boolean;
    question: AddressQuestionData;
    name?: string;
}>();

const emit = defineEmits<{
    close: [];
    confirm: [];
}>();

// ----------[ Computed ]----------

const title = computed(() => props.question.title.replace(":name", props.name ?? ""));
</script>

<template>
    <Dialog
        :open="open"
        size="sm"
        :title="title"
        initial-focus="[data-question-cancel]"
        data-address-question
        @close="emit('close')"
    >
        <div class="px-4 pt-1 pb-3">
            <template v-if="question.oldAddress">
                <dl
                    class="grid grid-cols-[44px_minmax(0,1fr)] gap-y-1 rounded-lg border border-border bg-bg-2 px-3 py-2.5 text-field"
                >
                    <dt class="text-text-3">{{ translate("journal-links.frontend.tunnels.question.now") }}</dt>
                    <dd class="wrap-anywhere text-text">{{ question.oldAddress }}</dd>
                    <template v-if="question.newAddress">
                        <dt class="text-text-3">{{ translate("journal-links.frontend.tunnels.question.then") }}</dt>
                        <dd class="wrap-anywhere text-text">{{ question.newAddress }}</dd>
                    </template>
                </dl>
            </template>
            <AddressedChats :title="question.endsLabel" :chats="question.ends" is-ending data-question-ends />
            <template v-if="question.stays.length > 0">
                <AddressedChats
                    :title="translate('journal-links.frontend.tunnels.question.stays')"
                    :chats="question.stays"
                    data-question-stays
                />
            </template>
        </div>
        <template #footer>
            <GhostButton data-question-cancel @click="emit('close')">
                {{ translate("core.frontend.words.cancel") }}
            </GhostButton>
            <DangerButton data-question-confirm @click="emit('confirm')">{{ question.confirm }}</DangerButton>
        </template>
    </Dialog>
</template>
