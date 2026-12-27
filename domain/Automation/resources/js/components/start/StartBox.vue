<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import { openFloatingChat, openMinimisedChat } from "@domain/chat/exports/floatingChat";
import MessageBox from "@domain/chat/exports/MessageBox.vue";
import FieldNote from "@components/form/FieldNote.vue";
import type { AutomationStartData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import { useStartPlace } from "../../composables/useStartPlace";
import { viewerZone } from "../../timeZones";
import PlaceMenu from "./PlaceMenu.vue";

/**
 * The box that asks the agent of a chat to make an automation: what it should do in the user's own words, with files.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    start: AutomationStartData;
}>();

// ----------[ State ]----------

const form = useForm({
    body: "",
    files: [] as File[],
});

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_WIDTH);
const { place, choose } = useStartPlace(() => props.start.places);

// ----------[ Computed ]----------

const refusal = computed(() => Object.values(form.errors)[0]);

// ----------[ Methods ]----------

function send(): void {
    const chat = place.value;

    if (chat === null) return;

    form.transform((values) => ({ ...values, place: chat.place, timezone: viewerZone() })).post(props.start.askHref, {
        onSuccess: () => (isPhone.value ? openMinimisedChat(chat.inboxId) : openFloatingChat(chat.inboxId)),
    });
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <MessageBox
            v-model:body="form.body"
            v-model:files="form.files"
            :placeholder="translate('automation.frontend.start.ask')"
            :send-label="translate('automation.frontend.start.send')"
            :is-sending="form.processing"
            :is-sendable="place !== null"
            :focuses="false"
            data-automation-ask
            @send="send"
        >
            <template v-if="place">
                <PlaceMenu :places="start.places" :chosen="place" @choose="choose" />
            </template>
        </MessageBox>
        <template v-if="refusal">
            <FieldNote tone="error">{{ refusal }}</FieldNote>
        </template>
    </div>
</template>
