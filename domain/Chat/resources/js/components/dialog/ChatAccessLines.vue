<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingItem from "@components/display/SettingItem.vue";
import type { AgentAccessLineData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * What the agents of a chat work with there, each with how far they may go and what lets them do less.
 */

// ----------[ Setup ]----------

defineProps<{
    accesses: AgentAccessLineData[];
}>();
</script>

<template>
    <section class="pb-4" data-chat-accesses>
        <h3 class="m-0 px-4 text-small font-normal text-text-3">{{ translate("chat.frontend.users.accesses") }}</h3>
        <template v-for="access in accesses" :key="access.title">
            <SettingItem :title="access.title" :hint="access.line" data-chat-access>
                <template v-if="access.action">
                    <PageActionButton :action="access.action" />
                </template>
            </SettingItem>
        </template>
    </section>
</template>
