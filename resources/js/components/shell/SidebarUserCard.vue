<script setup lang="ts">
import { computed, watch } from "vue";
import Icon from "@components/icon/Icon.vue";
import Tooltip from "@components/display/Tooltip.vue";
import { useAppContext } from "@/framework/appContext";
import type { ShellData } from "@/generated/types/all";
import UserMenu from "./UserMenu.vue";
import ViewerAvatar from "./ViewerAvatar.vue";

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
                        <ViewerAvatar :initials="initials" />
                        <template v-if="!isMini">
                            <span class="flex min-w-0 flex-1 flex-col">
                                <span class="truncate text-[13px] font-medium text-text">{{ name }}</span>
                                <span class="truncate text-[12px] text-text-3">{{ roleLabel }}</span>
                            </span>
                            <Icon name="account-caret" :size="14" />
                        </template>
                    </template>
                </UserMenu>
            </template>
        </Tooltip>
    </div>
</template>
