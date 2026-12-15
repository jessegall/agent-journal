<script setup lang="ts">
import ViewerAvatar from "@components/shell/ViewerAvatar.vue";
import Icon from "@components/icon/Icon.vue";
import { useViewer } from "@/composables/useViewer";

/**
 * The avatar of the signed-in actor, with the name and, when it differs from the name, the role beside it where there is
 * room.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini?: boolean;
}>();

// ----------[ Composables ]----------

const { name, roleLine } = useViewer();
</script>

<template>
    <ViewerAvatar />
    <template v-if="!isMini">
        <span class="flex min-w-0 flex-1 flex-col">
            <span class="truncate text-[13px] font-medium text-text">{{ name }}</span>
            <template v-if="roleLine">
                <span class="truncate text-[12px] text-text-3">{{ roleLine }}</span>
            </template>
        </span>
        <Icon name="account-caret" :size="14" />
    </template>
</template>
