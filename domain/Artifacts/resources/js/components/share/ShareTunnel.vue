<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ArtifactTunnelData } from "@generated/types/artifacts";

/**
 * One service that could give the journal a public address, with what to press for it.
 */

// ----------[ Setup ]----------

defineProps<{
    tunnel: ArtifactTunnelData;
}>();
</script>

<template>
    <div class="mt-2 flex items-center gap-2.5" :data-share-tunnel="tunnel.key">
        <Icon :name="tunnel.icon" :size="16" class="flex-none text-text-3" />
        <span class="min-w-0 flex-1 text-field">
            <b class="block font-medium text-text">{{ tunnel.name }}</b>
            <small class="block text-small text-text-3">{{ tunnel.state }}</small>
            <template v-if="tunnel.opens">
                <small class="block text-small text-text-2" data-tunnel-opens>{{ tunnel.opens }}</small>
            </template>
            <template v-if="tunnel.caution">
                <small class="block text-small text-text-2" data-tunnel-caution>{{ tunnel.caution }}</small>
            </template>
        </span>
        <template v-if="tunnel.action">
            <PageActionButton :action="tunnel.action" data-share-tunnel-action />
        </template>
    </div>
</template>
