<script setup lang="ts">
import { watch } from "vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import Select from "@components/form/Select.vue";
import { COLOR_SCHEME_CHOICE, colorSchemes } from "@shared/colorSchemes";
import { translate } from "@shared/translate";
import { COLOR_SCHEME_CHOICES } from "@shared/useCodeColors";
import { chooseStored, useStoredChoice } from "@shared/useStoredChoice";

/**
 * The Appearance section of the settings: the colours of all code, kept in this browser.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

const LABEL = translate("core.frontend.text.code_text.code_colors");

// ----------[ Composables ]----------

const schemeKey = useStoredChoice(
    COLOR_SCHEME_CHOICE,
    colorSchemes.map((scheme) => scheme.key),
);

// ----------[ Watchers ]----------

watch(schemeKey, (chosen) => chooseStored(COLOR_SCHEME_CHOICE, chosen));
</script>

<template>
    <div class="pt-6" data-appearance>
        <SettingGroup>
            <div class="px-settings-item flex items-center justify-between gap-3">
                <span class="text-field">{{ LABEL }}</span>
                <Select v-model="schemeKey" class="w-44" :options="COLOR_SCHEME_CHOICES" :aria-label="LABEL" />
            </div>
        </SettingGroup>
    </div>
</template>
