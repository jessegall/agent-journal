<script setup lang="ts">
import { computed, watch } from "vue";
import Tooltip from "@components/display/Tooltip.vue";
import { useAppContext } from "@/framework/appContext";
import type { ShellData } from "@/generated/types/all";
import UserMenu from "./UserMenu.vue";
import ViewerLabel from "@components/shell/ViewerLabel.vue";

const props = defineProps<{ shell: ShellData; isMini?: boolean }>();
const open = defineModel<boolean>("open", { required: true });
const { viewer } = useAppContext();
const roleLabel = computed(() => (viewer.value.type === "owner" ? props.shell.ownerLabel : props.shell.memberLabel));
const name = computed(() => viewer.value.name?.trim() || roleLabel.value);
const initials = computed(() =>
    name.value
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word.charAt(0))
        .join("")
        .toUpperCase(),
);
const triggerClass = computed(() => {
    const shape = props.isMini ? "size-8 justify-center" : "h-11 w-full gap-[9px] px-2 text-left leading-tight";

    return `rounded-control hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel ${shape}`;
});

watch(
    () => props.isMini,
    () => {
        open.value = false;
    },
);
</script>

<template>
    <div v-if="viewer.type !== 'guest'" :class="isMini ? 'flex justify-center' : 'px-2'">
        <Tooltip :text="name" :disabled="!isMini" :class="{ 'w-full': !isMini }">
            <template #default="{ describedBy }">
                <UserMenu
                    v-model:open="open"
                    :shell="shell"
                    :name="name"
                    :role-label="roleLabel"
                    :initials="initials"
                    :trigger-class="triggerClass"
                    :described-by="isMini ? describedBy : undefined"
                    :class="{ 'w-full': !isMini }"
                >
                    <template #trigger>
                        <ViewerLabel :initials="initials" :is-mini="isMini" :name="name" :role-label="roleLabel" />
                    </template>
                </UserMenu>
            </template>
        </Tooltip>
    </div>
</template>
