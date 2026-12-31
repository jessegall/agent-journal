<script setup lang="ts">
import NamingName from "@components/text/NamingName.vue";
import { computed } from "vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import { namePartsOf } from "@shared/spotlightMatches";

/**
 * One line of the Spotlight: its name with the letters that found it in bold, and at the right what it is.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    name: string;
    isNaming?: boolean;
    typed: string;
    place?: string | null;
    icon?: IconName | null;
    isActive: boolean;
    isDangerous?: boolean;
    mark?: string;
}>();

const emit = defineEmits<{
    choose: [];
    hover: [];
}>();

// ----------[ Computed ]----------

const parts = computed(() => namePartsOf(props.name, props.typed));
</script>

<template>
    <div
        :id="id"
        role="option"
        :aria-selected="isActive"
        :data-context-menu="mark"
        class="flex h-9 cursor-default items-center gap-3 rounded-control px-3 text-field pointer-coarse:h-11"
        :class="[isActive ? 'bg-sel' : '', isDangerous ? 'text-danger' : 'text-text']"
        data-spotlight-item
        @click="emit('choose')"
        @mousemove="emit('hover')"
    >
        <span class="flex size-4 flex-none items-center justify-center text-text-3">
            <template v-if="icon"><Icon :name="icon" :size="16" /></template>
        </span>
        <span class="min-w-0 flex-1 truncate">
            <NamingName :is-naming="Boolean(isNaming)">
                <template v-for="(part, index) in parts" :key="index">
                    <span :class="{ 'font-semibold': part.isFound }">{{ part.text }}</span>
                </template>
            </NamingName>
        </span>
        <template v-if="place">
            <span class="max-w-1/2 flex-none truncate text-small text-text-3">{{ place }}</span>
        </template>
    </div>
</template>
