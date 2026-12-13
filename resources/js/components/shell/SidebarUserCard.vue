<script setup lang="ts">
import { computed, watch } from "vue";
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

// ----------[ Computed ]----------

const triggerClass = computed(() => {
    const shape = props.isMini ? "size-8 justify-center" : "h-11 w-full gap-[9px] px-2 text-left leading-tight";

    return `rounded-control hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel ${shape}`;
});

// ----------[ Watchers ]----------

watch(
    () => props.isMini,
    () => {
        open.value = false;
    },
);
</script>

<template>
    <div v-if="!isGuest" :class="isMini ? 'flex justify-center' : 'px-2'">
        <Tooltip :text="name" :disabled="!isMini" :class="{ 'w-full': !isMini }">
            <template #default="{ describedBy }">
                <UserMenu
                    v-model:open="open"
                    :shell="shell"
                    :trigger-class="triggerClass"
                    :described-by="isMini ? describedBy : undefined"
                    :class="{ 'w-full': !isMini }"
                >
                    <template #trigger>
                        <ViewerLabel :is-mini="isMini" />
                    </template>
                </UserMenu>
            </template>
        </Tooltip>
    </div>
</template>
