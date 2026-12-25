<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import TitledSection from "@components/display/TitledSection.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { AccountChatsData } from "@generated/types/integrations";
import OverviewLine from "./OverviewLine.vue";

/**
 * The chats that use an account, each with what its agents may do; only the chat itself changes that, so a line opens it.
 */

// ----------[ Setup ]----------

defineProps<{
    chats: AccountChatsData;
}>();
</script>

<template>
    <TitledSection
        :title="translate('integrations.frontend.overview.used_in')"
        :count="chats.count"
        is-inset
        data-account-chats
    >
        <ul class="m-0 list-none p-0">
            <template v-for="line in chats.lines" :key="line.key">
                <OverviewLine :name="line.name" :data-account-chat="line.key">
                    <template v-if="line.line !== ''">
                        <p class="m-0 truncate text-small text-text-3">{{ line.line }}</p>
                    </template>
                    <template #end>
                        <span class="flex-none text-small text-text-2">{{ line.access }}</span>
                        <template v-if="line.action">
                            <PageActionButton :action="line.action" />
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
        </ul>
    </TitledSection>
</template>
