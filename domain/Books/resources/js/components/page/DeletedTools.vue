<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { timeOrDate } from "@shared/format";
import { translate } from "@shared/translate";
import type { BookPageDeletionData } from "@generated/types/books";

/**
 * What stands above a page that somebody deleted while it was read, on a phone in a card below it: who did and when, the way to put it back, and to go on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    deletion: BookPageDeletionData;
    nextHref: string | null;
}>();

// ----------[ State ]----------

const form = useForm({});

// ----------[ Methods ]----------

function putBack(): void {
    form.post(props.deletion.putBackHref, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <p class="m-0 flex min-w-0 flex-1 items-center gap-2 px-1.5 text-body" role="status" data-page-deleted>
        <Icon name="trash" :size="13" class="flex-none text-danger-text" />
        <span class="flex min-w-0 gap-2 max-[760px]:flex-col max-[760px]:gap-0">
            <span class="flex-none text-danger-text max-[760px]:text-text">
                {{ translate("books.frontend.page.deleted") }}
            </span>
            <span class="truncate text-text-3 max-[760px]:text-small">
                {{ deletion.name }} · {{ timeOrDate(deletion.time, new Date()) }}
            </span>
        </span>
    </p>
    <SecondaryButton
        class="max-[760px]:h-11 max-[760px]:px-3.5"
        :pending="form.processing"
        data-put-back
        @click="putBack"
    >
        {{ translate("books.frontend.page.put_back") }}
    </SecondaryButton>
    <template v-if="nextHref">
        <PrimaryButton :href="nextHref" class="ml-1.5 max-[760px]:h-11 max-[760px]:px-3.5">
            {{ translate("books.frontend.page.next") }}
        </PrimaryButton>
    </template>
</template>
