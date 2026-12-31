<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import QuietSelect from "@components/form/QuietSelect.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { SystemChoiceData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/**
 * The design system of the journal, chosen where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    settingsBlock: SystemChoiceData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Methods ]----------

function save(system: string): void {
    router.post(props.settingsBlock.save, { system }, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <SettingsItem
        :title="translate('artifacts.frontend.choice.label')"
        :line="translate('artifacts.frontend.choice.readable')"
        data-journal-design-system
    >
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
    </SettingsItem>
</template>
