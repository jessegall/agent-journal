<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Checkbox from "@components/form/Checkbox.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { useDialog } from "@shared/useDialog";
import { translate } from "@shared/translate";
import type { NarrowChatsFormData } from "@generated/types/integrations";

/**
 * The older chats of an account, each with a tick and the name of its project: those that stay ticked reach the
 * repository of that project alone from now on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    narrowForm: NarrowChatsFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({
    inboxIds: props.narrowForm.chats.map((chat) => chat.id),
});

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Computed ]----------

const submitLabel = computed(() =>
    translate("integrations.frontend.narrow_chats.submit", { count: form.inboxIds.length }),
);

// ----------[ Methods ]----------

function send(): void {
    form.post(props.narrowForm.storeHref, { preserveScroll: true, preserveState: true, onSuccess: () => close() });
}
</script>

<template>
    <form class="flex min-h-0 flex-col gap-3 p-4" data-narrow-chats @submit.prevent="send">
        <dl
            class="m-0 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 rounded-control border border-line px-3 py-2.5 text-small"
        >
            <dt class="text-text-3">{{ translate("integrations.frontend.narrow_chats.now") }}</dt>
            <dd class="m-0">{{ translate("integrations.frontend.narrow_chats.now_line") }}</dd>
            <dt class="text-text-3">{{ translate("integrations.frontend.narrow_chats.then") }}</dt>
            <dd class="m-0">{{ translate("integrations.frontend.narrow_chats.then_line") }}</dd>
        </dl>
        <ul class="m-0 max-h-80 list-none overflow-y-auto p-0">
            <template v-for="chat in narrowForm.chats" :key="chat.id">
                <li>
                    <label class="flex items-center gap-2 py-2 text-field max-mobile:py-3" :data-narrow-chat="chat.id">
                        <Checkbox v-model="form.inboxIds" :value="chat.id" />
                        <span class="min-w-0 flex-1 truncate">{{ chat.name }}</span>
                        <template v-if="chat.project">
                            <span class="max-w-1/2 flex-none truncate text-small text-text-3">{{ chat.project }}</span>
                        </template>
                    </label>
                </li>
            </template>
        </ul>
        <StepButtons class="ml-auto">
            <GhostButton @click="close">{{ translate("core.frontend.words.cancel") }}</GhostButton>
            <PrimaryButton
                :disabled="form.inboxIds.length === 0"
                :pending="form.processing"
                data-narrow-submit
                @click="send"
            >
                {{ submitLabel }}
            </PrimaryButton>
        </StepButtons>
    </form>
</template>
