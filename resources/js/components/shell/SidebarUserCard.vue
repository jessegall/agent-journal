<script setup lang="ts">
import { watch } from "vue";
import Tooltip from "@components/display/Tooltip.vue";
import { useViewer } from "@/composables/useViewer";
import type { ShellData } from "@/generated/types/all";
import UserMenu from "./UserMenu.vue";
import ViewerLabel from "@components/shell/ViewerLabel.vue";

// ----------[ Setup ]----------

const props = defineProps<{
    shell: ShellData;
    isMini?: boolean;
}>();

const open = defineModel<boolean>("open", { required: true });

// ----------[ Composables ]----------

const { isGuest, name } = useViewer();

// ----------[ Watchers ]----------

watch(
    () => props.isMini,
    () => {
        open.value = false;
    },
);
</script>

<template>
    <template v-if="!isGuest">
        <div :class="isMini ? 'flex justify-center' : 'px-2'">
            <Tooltip v-slot="{ describedBy }" :text="name" :disabled="!isMini" :class="{ 'w-full': !isMini }">
                <UserMenu
                    v-model:open="open"
                    :shell="shell"
                    :is-mini="isMini"
                    :described-by="isMini ? describedBy : undefined"
                    :class="{ 'w-full': !isMini }"
                >
                    <template #trigger>
                        <ViewerLabel :is-mini="isMini" />
                    </template>
                </UserMenu>
            </Tooltip>
        </div>
    </template>
</template>
