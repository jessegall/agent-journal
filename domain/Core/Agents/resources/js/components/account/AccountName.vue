<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { nextTick, ref, useTemplateRef } from "vue";
import Input from "@components/form/Input.vue";
import { translate } from "@shared/translate";
import type { AccountCardData } from "@generated/types/agents";

/**
 * The name of an account with the line below it. Renaming turns the name into a field: Enter or leaving it keeps the
 * new name, Escape or an empty name brings back the one it had, and a refusal stands in place of the line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    account: AccountCardData;
}>();

// ----------[ State ]----------

const isRenaming = ref(false);
const field = useTemplateRef<InstanceType<typeof Input>>("field");

const form = useForm({
    label: props.account.name,
});

// ----------[ Methods ]----------

async function rename(): Promise<void> {
    form.label = props.account.name;
    form.clearErrors();
    isRenaming.value = true;
    await nextTick();
    field.value?.focus();
}

function stop(): void {
    isRenaming.value = false;
    form.clearErrors();
}

function save(): void {
    const label = form.label.trim();

    if (!isRenaming.value || form.processing) return;

    if (!label || label === props.account.name) {
        stop();

        return;
    }

    form.post(props.account.renameUrl, { preserveScroll: true, preserveState: true, onSuccess: stop });
}

function selectText(event: FocusEvent): void {
    (event.currentTarget as HTMLInputElement).select();
}

// ----------[ Exports ]----------

defineExpose({
    rename,
});
</script>

<template>
    <div class="min-w-0 flex-1">
        <div class="flex h-7 min-w-0 items-center gap-1">
            <template v-if="isRenaming">
                <Input
                    ref="field"
                    v-model="form.label"
                    size="sm"
                    class="relative w-full"
                    :aria-label="translate('agents.frontend.account_name.label')"
                    :invalid="form.errors.label !== undefined"
                    :readonly="form.processing"
                    data-account-name
                    @focus="selectText"
                    @blur="save"
                    @keydown.enter.prevent="save"
                    @keydown.esc.stop="stop"
                />
            </template>
            <template v-else>
                <h2 class="truncate text-empty font-semibold text-text">{{ account.name }}</h2>
                <slot />
            </template>
        </div>
        <template v-if="form.errors.label">
            <p class="text-small text-danger" role="alert">{{ form.errors.label }}</p>
        </template>
        <template v-else>
            <p class="truncate text-small text-text-3">{{ account.line }}</p>
        </template>
    </div>
</template>
