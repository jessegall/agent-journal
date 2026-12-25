<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { AccountChatLineData } from "@generated/types/integrations";
import OverviewLine from "./OverviewLine.vue";

/**
 * A chat that uses an account, or several of them counted together, with what its agents may do there.
 */

// ----------[ Setup ]----------

defineProps<{
    line: AccountChatLineData;
}>();
</script>

<template>
    <OverviewLine :name="line.name" :data-account-chat="line.key">
        <template v-if="line.line !== ''">
            <p class="m-0 truncate text-small text-text-3">{{ line.line }}</p>
        </template>
        <template #end>
            <span class="flex-none text-small text-text-2">{{ line.access }}</span>
            <template v-if="line.limit">
                <PageActionButton :action="line.limit" />
            </template>
            <template v-if="line.href">
                <Link
                    :href="line.href"
                    :aria-label="line.name"
                    class="flex-none rounded-control p-1 text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
                >
                    <Icon name="chevron" :size="14" />
                </Link>
            </template>
        </template>
    </OverviewLine>
</template>
