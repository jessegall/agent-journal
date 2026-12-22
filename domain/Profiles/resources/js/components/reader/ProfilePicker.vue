<script setup lang="ts">
import { computed, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import { translate } from "@shared/translate";
import type { ProfileChoiceData } from "@generated/types/profiles";

/**
 * A quiet Add button that opens a searched menu of what a profile does not hold yet; choosing one adds it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    options: readonly ProfileChoiceData[];
    chosen: readonly string[];
}>();

const emit = defineEmits<{
    pick: [value: string];
}>();

const TRIGGER =
    "h-7 gap-1.5 rounded-control px-2 text-field text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel";

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const offered = computed(() =>
    props.options.filter(
        (option) =>
            !props.chosen.includes(option.value) &&
            option.label.toLowerCase().includes(words.value.trim().toLowerCase()),
    ),
);
</script>

<template>
    <Menu :label="label" align="left" :trigger-class="TRIGGER" keeps-open-without-items data-profile-picker>
        <template #trigger>
            <Icon name="plus" :size="13" />
            {{ label }}
        </template>
        <template #header>
            <MenuSearch v-model="words" :label="translate('profiles.frontend.profile_names.search')" />
        </template>
        <template v-for="option in offered" :key="option.value">
            <MenuItem :data-profile-option="option.value" @click="emit('pick', option.value)">
                {{ option.label }}
            </MenuItem>
        </template>
    </Menu>
</template>
