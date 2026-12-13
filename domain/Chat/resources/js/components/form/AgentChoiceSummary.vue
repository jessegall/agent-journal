<script setup lang="ts">
import MarkFrame from "@components/icon/MarkFrame.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import type { NewChatAccountData } from "@generated/types/chat";

/**
 * The account, the model and the effort an agent runs on.
 */

// ----------[ Setup ]----------

defineProps<{
    account?: NewChatAccountData;
    model: string;
    effort: string;
}>();
</script>

<template>
    <template v-if="account">
        <MarkFrame>
            <DriverMark :mark="account.mark" :size="11" />
        </MarkFrame>
        <span class="min-w-0 flex-1 truncate">
            <span class="text-small text-text" data-agent-runs-as>{{ account.label }}</span>
            <span class="ml-1.5 text-meta text-text-3" data-agent-settings>{{ model }} · {{ effort }}</span>
        </span>
    </template>
    <Icon name="caret" :size="13" class="flex-none text-text-3" />
</template>
