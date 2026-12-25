<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { useDialog } from "@shared/useDialog";
import { translate } from "@shared/translate";
import type { LimitChatsFormData } from "@generated/types/integrations";
import LimitedChatTick from "./LimitedChatTick.vue";

/**
 * The older chats of an account, each with a tick and the name of its project: those that stay ticked reach the
 * repository of that project alone from now on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    limitForm: LimitChatsFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

const EVERY_ID = props.limitForm.chats.map((chat) => chat.key);

// ----------[ State ]----------

const form = useForm({
    inboxIds: EVERY_ID,
});

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Computed ]----------

const submitLabel = computed(() =>
    translate("integrations.frontend.limit_chats.submit", { count: form.inboxIds.length }),
);

// ----------[ Methods ]----------

function send(): void {
    form.post(props.limitForm.storeHref, { preserveScroll: true, preserveState: true, onSuccess: () => close() });
}
</script>

<template>
    <form class="flex min-h-0 flex-col gap-3 p-4" data-limit-chats @submit.prevent="send">
        <dl
            class="m-0 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 rounded-control border border-line px-3 py-2.5 text-small"
        >
            <dt class="text-text-3">{{ translate("integrations.frontend.limit_chats.now") }}</dt>
            <dd class="m-0">{{ translate("integrations.frontend.limit_chats.now_line") }}</dd>
            <dt class="text-text-3">{{ translate("integrations.frontend.limit_chats.then") }}</dt>
            <dd class="m-0">{{ translate("integrations.frontend.limit_chats.then_line") }}</dd>
        </dl>
        <ul class="m-0 max-h-80 list-none overflow-y-auto p-0">
            <template v-for="chat in limitForm.chats" :key="chat.key">
                <LimitedChatTick v-model="form.inboxIds" :chat="chat" />
            </template>
        </ul>
        <StepButtons class="ml-auto">
            <GhostButton @click="close">{{ translate("core.frontend.words.cancel") }}</GhostButton>
            <PrimaryButton
                :disabled="form.inboxIds.length === 0"
                :pending="form.processing"
                data-limit-submit
                @click="send"
            >
                {{ submitLabel }}
            </PrimaryButton>
        </StepButtons>
    </form>
</template>
