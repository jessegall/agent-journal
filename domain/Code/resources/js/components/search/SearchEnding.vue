<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";

/**
 * Which files a search for text reads: every file, or those whose name ends one way.
 */

// ----------[ Setup ]----------

const ending = defineModel<string>({ required: true });

const ALL = translate("code.frontend.search.all_types");
const ENDINGS = [".php", ".ts", ".js", ".vue", ".css", ".json", ".md"];

// ----------[ Computed ]----------

const chosen = computed(() => ending.value || ALL);
</script>

<template>
    <Menu :label="translate('code.frontend.search.file_type')">
        <template #trigger>
            <span class="flex items-center gap-1 text-small whitespace-nowrap text-text-2">
                {{ chosen }}
                <Icon name="chevron" :size="10" class="rotate-90 text-text-3" />
            </span>
        </template>
        <MenuItem radio :checked="ending === ''" @click="ending = ''">{{ ALL }}</MenuItem>
        <MenuItem v-for="one in ENDINGS" :key="one" radio :checked="ending === one" @click="ending = one">
            {{ one }}
        </MenuItem>
    </Menu>
</template>
