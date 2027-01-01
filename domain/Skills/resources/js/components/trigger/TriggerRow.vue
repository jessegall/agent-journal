<script setup lang="ts">
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { SkillTriggerRowData } from "@generated/types/skills";

/**
 * One trigger at rest: its icon, name and values, with what a user can do about one that is missing or an agent's own.
 */

// ----------[ Setup ]----------

defineProps<{
    row: SkillTriggerRowData;
    isQuiet?: boolean;
    isFixed?: boolean;
}>();

const emit = defineEmits<{
    open: [];
    remove: [];
    share: [];
}>();
</script>

<template>
    <li
        class="flex gap-2.25 rounded-lg px-2.75 py-1 max-sm:py-2.25"
        :class="{ 'hover:bg-hover': !isFixed }"
        data-trigger-row
    >
        <Icon :name="row.icon" class="mt-1.25 flex-none text-text-3" />
        <div class="flex min-w-0 flex-1 flex-col">
            <component
                :is="isFixed || !row.isAvailable ? 'div' : 'button'"
                class="flex min-h-6 flex-wrap items-center gap-x-1.5 gap-y-0.5 text-left"
                :class="{ 'text-text-3': isQuiet }"
                data-trigger-open
                @click="!isFixed && row.isAvailable && emit('open')"
            >
                <span class="text-small">{{ row.label }}</span>
                <span
                    v-for="(chip, position) in row.chips"
                    :key="position"
                    class="max-w-full truncate rounded-[5px] bg-chip px-1.75 text-small"
                    :class="{ 'font-mono': chip.isCode, 'line-through': !row.isAvailable }"
                    data-trigger-chip
                >
                    {{ chip.text }}
                </span>
            </component>
            <div v-if="!row.isAvailable" class="flex items-center gap-1 text-small text-tone-warn">
                <span class="min-w-0 flex-1">{{ translate("skills.frontend.triggers.unavailable") }}</span>
                <button type="button" class="px-1.5 text-text-2" data-trigger-change @click="emit('open')">
                    {{ translate("skills.frontend.triggers.change") }}
                </button>
                <button type="button" class="px-1.5 text-text-2" data-trigger-remove @click="emit('remove')">
                    {{ translate("core.frontend.words.remove") }}
                </button>
            </div>
            <div v-if="row.onlyFor" class="flex items-center gap-1.5 text-small text-text-3">
                <ActorAvatar :name="row.onlyFor" />
                <span class="min-w-0 flex-1 truncate">
                    {{ translate("skills.frontend.triggers.only", { name: row.onlyFor }) }}
                </span>
                <button
                    v-if="!isFixed"
                    type="button"
                    class="px-1.5 text-text-2"
                    data-trigger-share
                    @click="emit('share')"
                >
                    {{ translate("skills.frontend.triggers.share") }}
                </button>
            </div>
        </div>
        <span v-if="row.isBuiltIn" class="flex-none text-small leading-6 text-text-4">
            {{ translate("skills.frontend.triggers.built_in") }}
        </span>
    </li>
</template>
