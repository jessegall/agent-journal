<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";
import type { ProfileChoiceData } from "@generated/types/profiles";

/**
 * The placeholders a brief can name, each with how it is written; picking one gives those words.
 */

// ----------[ Setup ]----------

defineProps<{
    placeholders: readonly ProfileChoiceData[];
}>();

const emit = defineEmits<{
    pick: [words: string];
}>();

const TRIGGER =
    "h-6 gap-1.5 rounded-control px-[7px] text-small text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text";

// ----------[ Methods ]----------

function typedOf(placeholder: string): string {
    return `{{ ${placeholder} }}`;
}
</script>

<template>
    <Menu
        :label="translate('profiles.frontend.new_profile.placeholder')"
        align="left"
        :width="330"
        :trigger-class="TRIGGER"
        data-new-profile-placeholders
    >
        <template #trigger>
            <Icon name="code" :size="13" />
            {{ translate("profiles.frontend.new_profile.placeholder") }}
        </template>
        <template v-for="placeholder in placeholders" :key="placeholder.value">
            <MenuItem :data-profile-option="placeholder.value" @click="emit('pick', typedOf(placeholder.value))">
                {{ placeholder.label }}
                <template #trailing>
                    <code class="text-small text-text-3">{{ typedOf(placeholder.value) }}</code>
                </template>
            </MenuItem>
        </template>
    </Menu>
</template>
