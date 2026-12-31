<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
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
            <SettingsItem :title="access.title" :line="access.line" data-chat-access>
                <template v-if="access.action" #default>
                    <PageActionButton :action="access.action" />
                </template>
            </SettingsItem>
        </template>
    </section>
</template>
