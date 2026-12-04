<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import TextLink from "@components/Text/TextLink.vue";
import TopBand from "@components/shell/TopBand.vue";
import { liveStage, retryLiveConnection } from "@/composables/useLiveConnection";

/**
 * The band across the top of the app while the live connection is lost: it says pages no longer update by themselves
 * and offers to connect again.
 */
const page = usePage();
</script>

<template>
    <template v-if="page.props.shell && liveStage === 'refused'">
        <TopBand edge="border-t-tone-warn" data-reconnecting-band>
            <template #lead>
                <Icon name="warn" :size="14" class="shrink-0 text-tone-warn" />
            </template>
            <strong class="shrink-0 font-semibold text-text">{{ page.props.shell.reconnecting }}</strong>
            <template #end>
                <TextLink class="shrink-0" @click="retryLiveConnection()">{{ page.props.shell.retry }}</TextLink>
            </template>
        </TopBand>
    </template>
</template>
