<script setup lang="ts">
import NamingName from "@components/text/NamingName.vue";
import { computed } from "vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import { namePartsOf, type NamePart } from "@shared/spotlightMatches";
import KeyboardKey from "@components/text/KeyboardKey.vue";

/**
 * One line of the Spotlight: its name with the letters that found it in bold, beside it what it stands in, and at the right
 * what it is or the keys that do the same. On a phone what it stands in goes under the name.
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
    parts?: NamePart[];
    detail?: NamePart[];
    keys?: string;
    isCode?: boolean;
}>();

const emit = defineEmits<{
    choose: [];
    hover: [];
}>();

// ----------[ Computed ]----------

const parts = computed(() => props.parts ?? namePartsOf(props.name, props.typed));
</script>

<template>
    <div
        :id="id"
        role="option"
        :aria-selected="isActive"
        :data-context-menu="mark"
        class="flex h-9 flex-none cursor-default items-center gap-3 rounded-control px-3 text-field pointer-coarse:h-11"
        :class="[
            isActive ? 'bg-sel' : '',
            isDangerous ? 'text-danger' : 'text-text',
            { 'max-[760px]:h-12': detail?.length },
        ]"
        data-spotlight-item
        @click="emit('choose')"
        @mousemove="emit('hover')"
    >
        <span class="flex size-4 flex-none items-center justify-center text-text-3">
            <template v-if="icon"><Icon :name="icon" :size="16" /></template>
        </span>
        <span class="flex min-w-0 flex-1 items-baseline gap-2 max-[760px]:flex-col max-[760px]:gap-0">
            <span class="max-w-full truncate" :class="isCode ? 'min-w-0 font-mono text-small' : 'flex-none'">
                <NamingName :is-naming="Boolean(isNaming)">
                    <template v-for="(part, index) in parts" :key="index">
                        <span :class="{ 'font-semibold': part.isFound }">{{ part.text }}</span>
                    </template>
                </NamingName>
            </span>
            <template v-if="detail?.length">
                <span class="max-w-full min-w-0 truncate text-small text-text-3">
                    <template v-for="(part, index) in detail" :key="index">
                        <span :class="{ 'font-semibold': part.isFound }">{{ part.text }}</span>
                    </template>
                </span>
            </template>
        </span>
        <template v-if="place">
            <span class="max-w-1/2 flex-none truncate text-small text-text-3">{{ place }}</span>
        </template>
        <template v-if="keys">
            <KeyboardKey variant="lined" decorative class="max-[760px]:hidden">{{ keys }}</KeyboardKey>
        </template>
    </div>
</template>
