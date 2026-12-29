<script setup lang="ts">
import { computed, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import type { ProfileChoiceData } from "@generated/types/profiles";
import { useProfileWords } from "../../composables/profileWords";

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

// ----------[ Composables ]----------

const word = useProfileWords();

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
    <Menu :label="label" align="left" look="quiet" keeps-open-without-items data-profile-picker>
        <template #trigger>
            <Icon name="plus" :size="13" />
            {{ label }}
        </template>
        <template #header>
            <MenuSearch v-model="words" :label="word('profile_names.search')" />
        </template>
        <template v-for="option in offered" :key="option.value">
            <MenuItem :data-profile-option="option.value" @click="emit('pick', option.value)">
                {{ option.label }}
            </MenuItem>
        </template>
    </Menu>
</template>
