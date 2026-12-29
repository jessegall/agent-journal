<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogFooter from "@components/dialog/DialogFooter.vue";
import { translate } from "@shared/translate";
import { gigabytes } from "./resourceDivision";

/**
 * The question before Docker restarts, such as with another amount of memory, as every project in it stops for a moment.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    open: boolean;
    memory?: { from: number; to: number };
    projects: string[];
}>();

const emit = defineEmits<{
    close: [];
    confirm: [];
}>();

// ----------[ Computed ]----------

const memoryRow = computed(() => {
    if (props.memory === undefined) return [];

    const value = translate("core.frontend.pages.settings.resources.restart.from_to", {
        from: gigabytes(props.memory.from, true),
        to: gigabytes(props.memory.to, true),
    });

    return [{ label: translate("core.frontend.pages.settings.resources.memory"), value }];
});

const rows = computed(() => [
    ...memoryRow.value,
    {
        label: translate("core.frontend.pages.settings.resources.restart.stops"),
        value: props.projects.join(", "),
    },
    {
        label: translate("core.frontend.pages.settings.resources.restart.agents"),
        value: translate("core.frontend.pages.settings.resources.restart.finish_first"),
    },
]);
</script>

<template>
    <Dialog
        :open="open"
        :title="translate('core.frontend.pages.settings.resources.restart.title')"
        size="sm"
        @close="emit('close')"
    >
        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2.5 px-4 py-4 text-field" data-resource-restart>
            <template v-for="row in rows" :key="row.label">
                <dt class="text-text-3">{{ row.label }}</dt>
                <dd class="min-w-0 text-text">{{ row.value }}</dd>
            </template>
        </dl>
        <DialogFooter>
            <SecondaryButton size="small" @click="emit('close')">
                {{ translate("core.frontend.words.cancel") }}
            </SecondaryButton>
            <PrimaryButton size="small" data-resource-restart-confirm @click="emit('confirm')">
                {{ translate("core.frontend.pages.settings.resources.restart.confirm") }}
            </PrimaryButton>
        </DialogFooter>
    </Dialog>
</template>
