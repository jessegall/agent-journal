<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import GhostButton from "@components/button/GhostButton.vue";
import { useLiveConnection } from "@/composables/useLiveConnection";
import type { ShellData } from "@/generated/types/all";

/**
 * A small mark at the bottom of the sidebar while the live connection is lost: the shell's reconnecting text and a button that asks
 * the connection to open again. Nothing shows while the connection holds.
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
        <div class="flex items-center gap-1.5 text-small text-danger" role="status" data-connection-lost>
            <Spinner />
            <span :class="{ 'sr-only': isMini }">{{ shell.reconnecting }}</span>
            <template v-if="!isMini">
                <GhostButton size="small" @click="retry">{{ shell.retry }}</GhostButton>
            </template>
        </div>
    </template>
</template>
