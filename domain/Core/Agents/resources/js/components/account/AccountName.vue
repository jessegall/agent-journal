<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { nextTick, ref, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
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
    if (!props.account.renameUrl) return;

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
    const url = props.account.renameUrl;

    if (!url || !isRenaming.value || form.processing) return;

    if (!label || label === props.account.name) {
        stop();

        return;
    }

    form.post(url, {
        only: ["accounts", "errors"],
        preserveScroll: true,
        preserveState: true,
        onSuccess: stop,
    });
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
            <slot name="mark" />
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
                <h2 class="min-w-0 truncate text-empty font-semibold text-text">
                    <template v-if="account.renameUrl">
                        <BaseButton
                            class="block max-w-full truncate hover:underline"
                            data-account-rename
                            @click="rename"
                        >
                            {{ account.name }}
                        </BaseButton>
                    </template>
                    <template v-else>{{ account.name }}</template>
                </h2>
                <slot />
            </template>
        </div>
        <template v-if="form.errors.label">
            <p class="text-small text-danger" role="alert">{{ form.errors.label }}</p>
        </template>
        <template v-else>
            <div class="flex min-w-0 items-center justify-between gap-2">
                <p class="m-0 truncate text-small text-text-3">{{ account.line }}</p>
                <slot name="aside" />
            </div>
        </template>
    </div>
</template>
