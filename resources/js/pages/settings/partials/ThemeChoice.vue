<script setup lang="ts">
import { computed } from "vue";
import QuietSelect from "@components/form/QuietSelect.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import { translate } from "@shared/translate";
import { useAppearance, type Appearance } from "@shared/useAppearance";

/**
 * Whether the journal shows light, dark or as the system does, which this browser keeps.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

const LABEL = translate("core.frontend.pages.settings.theme.label");

const CHOICES: { value: Appearance; label: string }[] = [
    { value: "system", label: translate("core.frontend.pages.settings.theme.system") },
    { value: "light", label: translate("core.frontend.pages.settings.theme.light") },
    { value: "dark", label: translate("core.frontend.pages.settings.theme.dark") },
];

// ----------[ Composables ]----------

const { appearance, update } = useAppearance();

// ----------[ Computed ]----------

const chosen = computed({
    get: () => appearance.value,
    set: update,
});
</script>

<template>
    <SettingsSection data-theme-choice>
        <SettingsItem :title="LABEL" :line="translate('core.frontend.pages.settings.theme.line')">
            <QuietSelect v-model="chosen" :label="LABEL" :options="CHOICES" />
        </SettingsItem>
    </SettingsSection>
</template>
