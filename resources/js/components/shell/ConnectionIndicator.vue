<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import GhostButton from "@components/button/GhostButton.vue";
import { useLiveConnection } from "@/composables/useLiveConnection";
import type { ShellData } from "@/generated/types/all";

/**
 * One line above the foot of the sidebar while the live connection is lost: that it connects again, and a button that
 * tries it at once. Nothing shows while the connection holds.
 */

// ----------[ Setup ]----------

defineProps<{
    shell: ShellData;
    isMini?: boolean;
}>();

// ----------[ Composables ]----------

const { isLost, retry } = useLiveConnection();
</script>

<template>
    <template v-if="isLost">
        <div
            class="flex h-8 flex-none items-center gap-[7px] text-small text-danger"
            :class="isMini ? 'justify-center' : 'pr-2 pl-4'"
            role="status"
            data-connection-lost
        >
            <Spinner />
            <span :class="{ 'sr-only': isMini }">{{ shell.reconnecting }}</span>
            <template v-if="!isMini">
                <GhostButton size="small" class="ml-auto" @click="retry">{{ shell.retry }}</GhostButton>
            </template>
        </div>
    </template>
</template>
