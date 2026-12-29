<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import QuietSelect from "@components/form/QuietSelect.vue";
import SettingLine from "@components/form/SettingLine.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import type { SystemChoiceData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/**
 * The design system of the journal, chosen where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    settingsBlock: SystemChoiceData;
}>();

// ----------[ Methods ]----------

function save(system: string): void {
    router.post(props.settingsBlock.save, { system }, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <section class="border-b border-border px-settings pt-3 pb-2" data-journal-design-system>
        <SettingLine :label="translate('artifacts.frontend.choice.label')">
            <QuietSelect
                :model-value="settingsBlock.value"
                :label="translate('artifacts.frontend.choice.label')"
                :options="settingsBlock.options"
                @update:model-value="save"
            >
                <template #after>
                    <MenuSeparator />
                    <MenuItem @click="router.visit(settingsBlock.newHref)">
                        {{ translate("artifacts.frontend.choice.new") }}
                    </MenuItem>
                </template>
            </QuietSelect>
        </SettingLine>
        <p class="m-0 px-2 pb-1 text-small text-text-3">{{ translate("artifacts.frontend.choice.readable") }}</p>
    </section>
</template>
