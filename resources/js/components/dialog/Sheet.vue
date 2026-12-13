<script setup lang="ts">
import DialogBody from "@components/dialog/DialogBody.vue";
import IconButton from "@components/button/IconButton.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Scrim from "@components/dialog/Scrim.vue";
import { useId } from "vue";
import { translate } from "@shared/translate";

/**
 * A titled panel that rises from the bottom at compact width, its body scrolling on its own. DialogRoot keeps the
 * focus inside it, moves the focus to its heading when it opens and back to what opened it when it closes; Escape and
 * Close ask the owner to close it.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        isOpen: boolean;
        title: string;
        raised?: boolean;
    }>(),
    {
        raised: false,
    },
);

defineSlots<{
    default?: () => unknown;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Composables ]----------

const titleId = useId();
</script>

<template>
    <DialogRoot
        :open="isOpen"
        position="bottom"
        :raised="raised"
        initial-focus="[data-sheet-heading]"
        @close="emit('close')"
    >
        <Scrim @close="emit('close')" />
        <div
            role="dialog"
            aria-modal="true"
            :aria-labelledby="titleId"
            tabindex="-1"
            class="relative z-(--z-dialog) w-full overflow-hidden rounded-t-card border border-border-2 bg-bg text-body text-text outline-none"
        >
            <div class="flex max-h-[85dvh] flex-col">
                <header class="flex h-[52px] shrink-0 items-center gap-3 border-b border-line pr-3 pl-5">
                    <h2
                        :id="titleId"
                        tabindex="-1"
                        data-sheet-heading
                        class="m-0 min-w-0 flex-1 text-title font-semibold"
                    >
                        {{ title }}
                    </h2>
                    <IconButton
                        icon="close"
                        :label="translate('core.frontend.dialog.sheet.close')"
                        @click="emit('close')"
                    />
                </header>
                <DialogBody><slot /></DialogBody>
            </div>
        </div>
    </DialogRoot>
</template>
