<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import type { ChatAgentData, ChatChoiceData } from "@generated/types/chat";

/**
 * The chat's agent at the right of the bar under the composer, whose menu opens above it: the agent with its driver
 * and model, its page, and its recent activity.
 */
defineProps<{
    agent: ChatAgentData;
    menuLabel: string;
    openAgentLabel: string;
    activityLabel: string;
    modelLabel: string;
    effortLabel: string;
}>();
const emit = defineEmits<{ activity: [] }>();

const isOpen = ref(false);
const trigger = ref<InstanceType<typeof Button> | null>(null);
const anchor = computed(() => (trigger.value?.$el as HTMLElement | undefined) ?? null);

// A choice saves on the agent at once and takes effect on its next run.
function choose(choice: ChatChoiceData): void {
    router.post(choice.url, {}, { preserveScroll: true, preserveState: true });
}

function showActivity(): void {
    isOpen.value = false;
    emit("activity");
}
</script>

<template>
    <Button
        ref="trigger"
        variant="ghost"
        size="small"
        aria-haspopup="dialog"
        :aria-expanded="isOpen"
        data-agent-menu-trigger
        @click="isOpen = !isOpen"
    >
        <DriverMark :mark="agent.mark" :size="12" />
        <span class="truncate">{{ agent.name }}</span>
    </Button>
    <Popover v-model:open="isOpen" :label="menuLabel" :anchor="anchor" side="above" align="right" :width="280">
        <div class="flex flex-col" data-agent-menu>
            <div class="flex items-center gap-2 border-b border-line px-3 py-2.5">
                <DriverMark :mark="agent.mark" :size="16" />
                <div class="min-w-0">
                    <p class="truncate text-body font-medium text-text">{{ agent.name }}</p>
                    <p class="truncate text-small text-text-3">{{ agent.line }}</p>
                </div>
            </div>
            <template v-if="agent.models.length > 0">
                <div class="flex flex-col border-b border-line p-1" data-agent-models>
                    <GroupLabel class="px-2 pt-1">{{ modelLabel }}</GroupLabel>
                    <template v-for="choice in agent.models" :key="choice.label">
                        <MenuItem radio :checked="choice.isCurrent" @click="choose(choice)">{{
                            choice.label
                        }}</MenuItem>
                    </template>
                </div>
            </template>
            <template v-if="agent.efforts.length > 0">
                <div class="flex flex-col border-b border-line p-1" data-agent-efforts>
                    <GroupLabel class="px-2 pt-1">{{ effortLabel }}</GroupLabel>
                    <template v-for="choice in agent.efforts" :key="choice.label">
                        <MenuItem radio :checked="choice.isCurrent" @click="choose(choice)">{{
                            choice.label
                        }}</MenuItem>
                    </template>
                </div>
            </template>
            <div class="flex flex-col p-1">
                <MenuItem :href="agent.href" @click="isOpen = false">{{ openAgentLabel }}</MenuItem>
                <MenuItem data-agent-activity @click="showActivity">{{ activityLabel }}</MenuItem>
            </div>
        </div>
    </Popover>
</template>
