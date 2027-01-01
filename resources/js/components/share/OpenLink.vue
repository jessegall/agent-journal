<script setup lang="ts">
import DangerOutlineButton from "@components/button/DangerOutlineButton.vue";
import { dateTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { SharedLinkShown } from "@shared/useEndLink";
import LinkDetails from "./LinkDetails.vue";

/**
 * A link that stands: what it shows, when its viewer limit resets and the way to end it.
 */

// ----------[ Setup ]----------

defineProps<{
    link: SharedLinkShown;
    limitResetsAt: string | null;
    isEnding: boolean;
}>();

const emit = defineEmits<{
    end: [];
}>();
</script>

<template>
    <LinkDetails :link="link" />
    <template v-if="limitResetsAt">
        <p class="m-0 text-text-2">
            {{ translate("core.frontend.share.link.limit", { date: dateTime(limitResetsAt) }) }}
        </p>
    </template>
    <DangerOutlineButton class="mt-1 self-start" :pending="isEnding" data-link-end @click="emit('end')">
        {{ translate("core.frontend.share.link.end") }}
    </DangerOutlineButton>
</template>
