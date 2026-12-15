<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Input from "@components/form/Input.vue";
import UnitInput from "@components/form/UnitInput.vue";
import { update } from "@/routes/settings";
import type { SettingData } from "@/generated/types/core";
import { useSettingLabels } from "./settingLabels";

/**
 * The value of a number or text setting with its unit beside it; Save and Cancel show only while it is being changed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: SettingData;
}>();

// ----------[ State ]----------

const form = useForm({
    value: String(props.setting.value),
});

// ----------[ Composables ]----------

const labels = useSettingLabels();

// ----------[ Computed ]----------

const isEdited = computed(() => form.value !== String(props.setting.value));

// ----------[ Methods ]----------

function save(): void {
    form.post(update.url(props.setting.key), { preserveScroll: true });
}

function cancel(): void {
    form.value = String(props.setting.value);
    form.clearErrors();
}
</script>

<template>
    <form class="flex flex-col items-end gap-1" @submit.prevent="save">
        <div class="flex items-center gap-2">
            <template v-if="setting.unit">
                <UnitInput v-model="form.value" :unit="setting.unit" :label="setting.label" />
            </template>
            <template v-else>
                <Input v-model="form.value" :aria-label="setting.label" class="w-36 text-right" />
            </template>
            <template v-if="isEdited">
                <SecondaryButton type="submit" size="small" :pending="form.processing" data-setting-save>
                    {{ labels.save }}
                </SecondaryButton>
                <GhostButton size="small" data-setting-cancel @click="cancel">{{ labels.cancel }}</GhostButton>
            </template>
        </div>
        <template v-if="form.errors.value">
            <p role="alert" class="text-small text-danger">{{ form.errors.value }}</p>
        </template>
    </form>
</template>
