<script setup lang="ts">
import { computed } from "vue";
import Chip from "@components/display/Chip.vue";
import Icon from "@components/icon/Icon.vue";
import Card from "@components/layout/Card.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import type { SettingItemView, SettingsGroupView, SettingsPage } from "@shared/CoreTypes";
import ResourceLimitInput from "./ResourceLimitInput.vue";

const props = defineProps<{ capacity: NonNullable<SettingsPage["machineCapacity"]>; group: SettingsGroupView }>();
const emit = defineEmits<{ saveSetting: [group: SettingsGroupView, item: SettingItemView, value: string] }>();
const memory = computed(() => props.capacity.memoryBytes / 1_000_000_000);
const groups = [
    { title: "Agents", note: "each container", icon: "agents", prefix: "agent_" },
    { title: "The journal", note: "all its services together", icon: "journal", prefix: "journal_" },
] as const;
const sections = computed(() => groups.map(section => ({
    ...section,
    items: props.group.items.filter(item => item.key.startsWith(section.prefix)),
})));
</script>

<template>
    <Card tone="plain" padding="none" class="overflow-hidden">
        <header class="flex flex-wrap items-center gap-3 p-4">
            <ListItemIcon name="activity" />
            <div class="min-w-0 flex-1">
                <h3 class="text-[13.5px] font-semibold text-text">{{ group.label }}</h3>
                <p class="text-small text-text-3">{{ group.description }}</p>
            </div>
            <div class="flex shrink-0 gap-1.5">
                <Chip variant="filled"><Icon name="chip" :size="13" />{{ capacity.cores }} cores</Chip>
                <Chip variant="filled"><Icon name="ram" :size="13" />{{ Number(memory.toFixed(1)) }} GB</Chip>
            </div>
        </header>
        <section v-for="section in sections" :key="section.prefix" class="border-t border-line">
            <h4 class="flex items-center gap-1.5 border-b border-line bg-bg-2 px-4 py-2 text-[10.5px] font-semibold tracking-wider text-text-3 uppercase">
                <Icon :name="section.icon" :size="13" />
                <span>{{ section.title }}</span>
                <span class="font-normal tracking-normal text-text-4 normal-case">{{ section.note }}</span>
            </h4>
            <div class="divide-y divide-line">
                <ResourceLimitInput v-for="item in section.items" :key="item.key" :item="item"
                    :cores="capacity.cores" :memory="memory" @save="value => emit('saveSetting', group, item, value)" />
            </div>
        </section>
        <footer class="flex items-center gap-2 border-t border-line bg-bg-2 px-4 py-2.5 text-small text-text-3">
            <Icon name="info" :size="14" />
            Agents get new limits when they next start, the journal when it next restarts
        </footer>
    </Card>
</template>
