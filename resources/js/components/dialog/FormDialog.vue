<script setup lang="ts">
import CreationDialog from "@components/dialog/CreationDialog.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import type { CreationFormData, DialogDraftData } from "@/generated/types/core";
import { useDialog } from "@shared/useDialog";

/**
 * A form that is read when its dialog opens, which stands as an empty frame until it is read. One that may be drafted
 * takes a sentence for an agent, and the draft as it comes.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        content?: CreationFormData;
        isDrafted?: boolean;
        draft?: DialogDraftData | null;
    }>(),
    {
        content: undefined,
        isDrafted: false,
        draft: null,
    },
);

const emit = defineEmits<{
    close: [];
}>();

const HAS_WAITED = props.content === undefined;

// ----------[ State ]----------

let cancelRead: (() => void) | null = null;

// ----------[ Composables ]----------

const { reload } = useDialog();

// ----------[ Methods ]----------

function read(asked: Record<string, string>): void {
    cancelRead?.();
    reload({ only: ["fields"], data: asked, onCancelToken: (token) => (cancelRead = token.cancel) });
}
</script>

<template>
    <template v-if="content">
        <CreationDialog
            open
            :appears="!HAS_WAITED"
            :form="content"
            :is-drafted="isDrafted"
            :draft="draft"
            @read="read"
            @close="emit('close')"
        />
    </template>
    <template v-else>
        <OpenedDialog size="md" />
    </template>
</template>
