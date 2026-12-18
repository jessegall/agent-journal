<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import TextDivider from "@components/layout/TextDivider.vue";
import type { LocalProjectStartData } from "@generated/types/core";

/**
 * The other ways to get a project for a new chat: the pages that add one, and connecting a folder of this machine.
 */

// ----------[ Types ]----------

type Way = {
    value: string;
    label: string;
    icon: IconName;
};

// ----------[ Setup ]----------

defineProps<{
    label: string;
    connectWays: (Way & { href?: string })[];
    localWays: (Way & { start: LocalProjectStartData })[];
}>();

const emit = defineEmits<{
    connect: [start: LocalProjectStartData];
}>();
</script>

<template>
    <div class="flex flex-col gap-2.5">
        <TextDivider :text="label" />
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2" data-new-chat-ways>
            <template v-for="way in connectWays" :key="way.value">
                <SecondaryButton :href="way.href" size="large" is-wide data-new-chat-way>
                    <Icon :name="way.icon" :size="14" />
                    {{ way.label }}
                </SecondaryButton>
            </template>
            <template v-for="way in localWays" :key="way.value">
                <SecondaryButton size="large" is-wide data-new-chat-local @click="emit('connect', way.start)">
                    <Icon :name="way.icon" :size="14" />
                    {{ way.label }}
                </SecondaryButton>
            </template>
        </div>
    </div>
</template>
