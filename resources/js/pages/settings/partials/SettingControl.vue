<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import SettingItem from "@components/display/SettingItem.vue";
import Input from "@components/form/Input.vue";
import Toggle from "@components/form/Toggle.vue";
import GhostButton from "@components/button/GhostButton.vue";
import { reset, update } from "@/routes/settings";
import type { SettingData } from "@/generated/types/core";

/**
 * One setting with its control: a switch saves as it is flipped, a text or number with its button, and a changed one can
 * go back to its default.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: SettingData;
    saveLabel: string;
    resetLabel: string;
}>();

// ----------[ State ]----------

const form = useForm({
    value: String(props.setting.value),
});

// ----------[ Methods ]----------

function save(): void {
    form.post(update.url(props.setting.key), { preserveScroll: true });
}

function flip(isOn: boolean): void {
    router.post(update.url(props.setting.key), { value: isOn ? "1" : "0" }, { preserveScroll: true });
}

function resetToDefault(): void {
    router.post(reset.url(props.setting.key), {}, { preserveScroll: true });
}
</script>

<template>
    <SettingItem :title="setting.label" :data-setting="setting.key">
        <div class="flex items-center gap-2">
            <template v-if="setting.type === 'switch'">
                <Toggle :label="setting.label" :model-value="setting.value === true" @update:model-value="flip" />
            </template>
            <template v-else>
                <form class="flex items-center gap-2" @submit.prevent="save">
                    <Input v-model="form.value" :aria-label="setting.label" class="w-40" />
                    <GhostButton type="submit" size="small" :pending="form.processing">{{ saveLabel }}</GhostButton>
                </form>
            </template>
            <template v-if="setting.isChanged">
                <GhostButton size="small" data-setting-reset @click="resetToDefault">{{ resetLabel }}</GhostButton>
            </template>
        </div>
        <template v-if="form.errors.value">
            <p role="alert" class="text-small text-danger">
                {{ form.errors.value }}
            </p>
        </template>
    </SettingItem>
</template>
