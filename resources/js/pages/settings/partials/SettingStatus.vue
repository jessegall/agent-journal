<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { SaveStatus } from "@shared/savedChange";
import type { SettingData } from "@/generated/types/core";
import { useSettingList } from "./settingList";

/**
 * The one place beside a setting's control: a spinner while its value saves, a check for a moment once it is saved,
 * and otherwise the reset of a changed setting, shown while its row is hovered or holds the keyboard focus.
 */

// ----------[ Setup ]----------

defineProps<{
    status: SaveStatus;
    setting: SettingData;
}>();

const emit = defineEmits<{
    reset: [];
}>();

// ----------[ Composables ]----------

const settings = useSettingList();
</script>

<template>
    <span class="flex size-7 flex-none items-center justify-center text-text-3" data-setting-status>
        <SwitchCase :value="status">
            <template #saving>
                <Spinner size="md" />
                <span class="sr-only" role="status">{{ settings.saving }}</span>
            </template>
            <template #saved>
                <Icon name="tick" :size="15" bold class="text-tone-good" />
                <span class="sr-only" role="status">{{ settings.saved }}</span>
            </template>
            <template #idle>
                <template v-if="setting.isChanged">
                    <IconButton
                        icon="reset"
                        :label="setting.resetLabel"
                        class="opacity-0 group-focus-within/setting:opacity-100 group-hover/setting:opacity-100 focus-visible:opacity-100"
                        data-setting-reset
                        @click="emit('reset')"
                    />
                </template>
            </template>
        </SwitchCase>
    </span>
</template>
