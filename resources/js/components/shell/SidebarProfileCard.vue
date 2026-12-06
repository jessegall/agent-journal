<script setup lang="ts">
import { computed, useTemplateRef, watch } from "vue";
import Icon from "@components/icon/Icon.vue";
import Tooltip from "@components/display/Tooltip.vue";
import { useAppContext } from "@/framework/appContext";
import type { ShellData } from "@/generated/types/all";
import UserMenu from "./UserMenu.vue";
import ViewerAvatar from "./ViewerAvatar.vue";

const props = defineProps<{ shell: ShellData; isMini?: boolean }>();
const open = defineModel<boolean>("open", { required: true });
const anchor = useTemplateRef<HTMLButtonElement>("anchor");
const { viewer } = useAppContext();
const roleLabel = computed(() => viewer.value.type === "owner" ? props.shell.ownerLabel : props.shell.memberLabel);
const name = computed(() => viewer.value.name?.trim() || roleLabel.value);
const initials = computed(() => name.value.split(/\s+/).slice(0, 2).map((word) => word.charAt(0)).join("").toUpperCase());

watch(() => props.isMini, () => { open.value = false; });
</script>

<template>
    <div v-if="viewer.type !== 'guest'" :class="isMini ? 'flex justify-center' : 'px-2'">
        <Tooltip :text="name" :disabled="!isMini" :class="{ 'w-full': !isMini }">
            <template #default="{ describedBy }">
                <button
                    ref="anchor"
                    type="button"
                    :aria-label="shell.accountLabel"
                    :aria-describedby="isMini ? describedBy : undefined"
                    aria-haspopup="dialog"
                    :aria-expanded="open"
                    class="flex items-center rounded-control hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus"
                    :class="[isMini ? 'size-8 justify-center' : 'h-11 w-full gap-[9px] px-2 text-left leading-tight', { 'bg-sel': open }]"
                    @click="open = !open"
                >
                    <ViewerAvatar :initials="initials" />
                    <template v-if="!isMini">
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="truncate text-[13px] font-medium text-text">{{ name }}</span>
                            <span class="truncate text-[12px] text-text-3">{{ roleLabel }}</span>
                        </span>
                        <Icon name="account-caret" :size="14" />
                    </template>
                </button>
            </template>
        </Tooltip>
        <UserMenu v-model:open="open" :shell="shell" :anchor="anchor" :name="name" :role-label="roleLabel" :initials="initials" />
    </div>
</template>
