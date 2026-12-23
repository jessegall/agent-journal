<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import NameBlock from "@components/text/NameBlock.vue";
import { translate } from "@shared/translate";
import type { ChatAgentProfileData } from "@generated/types/chat";

/**
 * The profile a chat's agent works by, with what it gives the agent. It is chosen once, so it opens the profile and
 * offers no other.
 */

// ----------[ Setup ]----------

defineProps<{
    profile: ChatAgentProfileData;
}>();
</script>

<template>
    <div class="border-b border-line px-1 py-1" data-agent-profile>
        <component
            :is="profile.href ? Link : 'div'"
            :href="profile.href ?? undefined"
            class="grid gap-1 rounded-field px-2 py-1.5 outline-none"
            :class="
                profile.href && 'hover:bg-hover focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-inset'
            "
        >
            <span class="text-small text-text-3">{{ translate("chat.frontend.agent_menu.profile") }}</span>
            <span class="flex items-center gap-2">
                <Icon name="id-card" :size="16" class="flex-none text-text-3" />
                <NameBlock :dim="!profile.href">
                    <template #title>
                        <b class="text-body font-medium">{{ profile.name }}</b>
                    </template>
                    <template v-if="profile.line" #subline>{{ profile.line }}</template>
                </NameBlock>
                <template v-if="profile.href">
                    <Icon name="chevron" :size="12" class="flex-none text-text-3" />
                </template>
            </span>
        </component>
    </div>
</template>
