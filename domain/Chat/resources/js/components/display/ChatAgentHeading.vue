<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import NameBlock from "@components/text/NameBlock.vue";
import type { AgentMenuHeadingData } from "@generated/types/chat";

/**
 * What another domain says of a chat's agent, such as the profile it works by, with what that gives the agent. It opens
 * its page and offers no other.
 */

// ----------[ Setup ]----------

defineProps<{
    heading: AgentMenuHeadingData;
}>();
</script>

<template>
    <div class="border-b border-line px-1 py-1" data-agent-heading>
        <component
            :is="heading.href ? Link : 'div'"
            :href="heading.href ?? undefined"
            class="grid gap-1 rounded-field px-2 py-1.5 outline-none"
            :class="
                heading.href && 'hover:bg-hover focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-inset'
            "
        >
            <span class="text-small text-text-3">{{ heading.label }}</span>
            <span class="flex items-center gap-2">
                <Icon :name="heading.icon" :size="16" class="flex-none text-text-3" />
                <NameBlock :dim="!heading.href">
                    <template #title>
                        <b class="text-body font-medium">{{ heading.name }}</b>
                    </template>
                    <template v-if="heading.line" #subline>{{ heading.line }}</template>
                </NameBlock>
                <template v-if="heading.href">
                    <Icon name="chevron" :size="12" class="flex-none text-text-3" />
                </template>
            </span>
        </component>
    </div>
</template>
