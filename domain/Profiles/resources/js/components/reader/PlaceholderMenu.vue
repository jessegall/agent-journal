<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { ProfileChoiceData } from "@generated/types/profiles";
import { useProfileWords } from "../../composables/profileWords";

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

// ----------[ Composables ]----------

const word = useProfileWords();

// ----------[ Methods ]----------

function typedOf(placeholder: string): string {
    return `{{ ${placeholder} }}`;
}
</script>

<template>
    <Menu
        :label="word('new_profile.placeholder')"
        align="left"
        :width="330"
        look="small"
        data-new-profile-placeholders
    >
        <template #trigger>
            <Icon name="plus" :size="13" />
            {{ word("new_profile.placeholder") }}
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
