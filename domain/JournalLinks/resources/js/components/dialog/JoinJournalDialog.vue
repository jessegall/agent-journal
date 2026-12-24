<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, useId, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import type { InvitePreviewData, JoinJournalContentData } from "@generated/types/journallinks";
import { preview, store } from "@generated/routes/journal-links";
import { translate } from "@shared/translate";
import { readInviteIn } from "../../composables/flashedInvites";
import PastedInvite from "../invite/PastedInvite.vue";

/**
 * Joins another journal with the link of its invite. A pasted link first shows whose journal it is and which chat it
 * opens.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: JoinJournalContentData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("journal-links.frontend.join.title");
const TYPING_MILLISECONDS = 300;

// ----------[ State ]----------

const link = ref("");
const invite = ref<InvitePreviewData | null>(null);
let typing: number | undefined;

const reading = useForm({
    link: "",
}).dontRemember("link");

const joining = useForm({
    link: "",
}).dontRemember("link");

// ----------[ Composables ]----------

const inputId = useId();
const errorId = useId();

// ----------[ Watchers ]----------

watch(link, readSoon);

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => window.clearTimeout(typing));

// ----------[ Methods ]----------

function readSoon(): void {
    window.clearTimeout(typing);
    reading.cancel();
    reading.clearErrors();
    joining.clearErrors();
    invite.value = null;

    if (link.value.trim() !== "") typing = window.setTimeout(read, TYPING_MILLISECONDS);
}

function read(): void {
    const requested = link.value;

    reading.link = requested;
    reading.post(preview.url(), {
        preserveScroll: true,
        showProgress: false,
        onSuccess: (page) => {
            if (requested === link.value) invite.value = readInviteIn(page.flash);
        },
    });
}

function join(): void {
    if (!invite.value) return;

    joining.link = link.value;
    joining.post(store.url(), { onError: () => (invite.value = null) });
}
</script>

<template>
    <Dialog open :title="TITLE" data-join-journal @close="emit('close')">
        <form class="flex flex-col gap-3 px-4 pt-1 pb-4" @submit.prevent="join">
            <div class="flex items-center gap-3">
                <label class="sr-only" :for="inputId">{{ translate("journal-links.frontend.join.paste") }}</label>
                <Input
                    :id="inputId"
                    v-model="link"
                    bare
                    class="h-9 flex-1 truncate"
                    :placeholder="translate('journal-links.frontend.join.paste')"
                    :spellcheck="false"
                    :invalid="reading.hasErrors || joining.hasErrors || undefined"
                    :aria-describedby="errorId"
                    data-join-link
                />
                <template v-if="reading.errors.link ?? joining.errors.link">
                    <FieldNote :id="errorId" tone="error" class="mt-0 flex-none">
                        {{ reading.errors.link ?? joining.errors.link }}
                    </FieldNote>
                </template>
            </div>
            <div class="flex items-center justify-between gap-3" :aria-busy="reading.processing">
                <PastedInvite :invite="invite" />
                <PrimaryButton
                    type="submit"
                    :disabled="invite === null"
                    :pending="joining.processing || reading.processing"
                    data-join-send
                >
                    {{ translate("journal-links.frontend.join.send") }}
                </PrimaryButton>
            </div>
        </form>
    </Dialog>
</template>
