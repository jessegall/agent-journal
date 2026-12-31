<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import QuietField from "@components/form/QuietField.vue";
import QuietSelect from "@components/form/QuietSelect.vue";
import SettingLine from "@components/form/SettingLine.vue";
import Toggle from "@components/form/Toggle.vue";
import ReaderPill from "@components/reader/ReaderPill.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { EditorAddressData, EditorDetailData } from "@generated/types/core";

/**
 * What belongs to a text beside its words. A change is saved at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    details: EditorDetailData[];
    textAddress: EditorAddressData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Methods ]----------

function save(detail: EditorDetailData, value: string): void {
    const href = detail.saveHref ?? props.textAddress.saveHref;

    if (!href) return;

    router.post(href, { [detail.name]: value }, { preserveState: true, preserveScroll: true, async: true });
}

function choicesOf(detail: EditorDetailData): { value: string; label: string }[] {
    return Object.entries(detail.choices).map(([value, label]) => ({ value, label }));
}
</script>

<template>
    <div class="flex flex-col gap-1 p-2" data-editor-details>
        <template v-for="detail in details" :key="detail.name">
            <SwitchCase :value="detail.type">
                <template #text>
                    <QuietField
                        :value="detail.value"
                        :label="detail.label"
                        :placeholder="detail.placeholder ?? undefined"
                        @change="save(detail, $event)"
                    />
                </template>
                <template #heading>
                    <h3 class="m-0 px-2 pt-5 pb-1 text-small font-normal text-text-3">{{ detail.label }}</h3>
                </template>
                <template #choice>
                    <SettingLine :label="detail.label">
                        <QuietSelect
                            :model-value="detail.value"
                            :label="detail.label"
                            :options="choicesOf(detail)"
                            @update:model-value="save(detail, $event)"
                        />
                    </SettingLine>
                </template>
                <template #switch>
                    <SettingLine :label="detail.label">
                        <Toggle
                            :model-value="detail.value === '1'"
                            :label="detail.label"
                            @update:model-value="save(detail, $event ? '1' : '0')"
                        />
                    </SettingLine>
                </template>
                <template #pill>
                    <template v-if="detail.pill"><ReaderPill :pill="detail.pill" is-line /></template>
                </template>
                <template #default>
                    <SettingLine :label="detail.label">
                        <span class="truncate text-text">{{ detail.value }}</span>
                    </SettingLine>
                </template>
            </SwitchCase>
        </template>
    </div>
</template>
