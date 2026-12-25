<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { RepositoryOptionData } from "@generated/types/integrations";

/**
 * A repository to tick for the list of a chat, or every one of an owner.
 */

// ----------[ Setup ]----------

defineProps<{
    option: RepositoryOptionData;
}>();

defineEmits<{
    flip: [];
}>();
</script>

<template>
    <li>
        <BaseButton
            role="checkbox"
            class="flex min-h-9 w-full items-center gap-2.5 rounded-control text-left text-field outline-none hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus disabled:opacity-60 pointer-coarse:min-h-11"
            :aria-checked="option.isListed"
            :disabled="option.isListed && option.removeHref === null"
            :data-repository-option="option.repository"
            @click="$emit('flip')"
        >
            <span
                class="grid size-4 flex-none place-items-center rounded border"
                :class="option.isListed ? 'border-text bg-text text-bg' : 'border-border-3'"
            >
                <template v-if="option.isListed"><Icon name="tick" :size="11" /></template>
            </span>
            <span class="min-w-0 truncate text-text" :class="{ 'font-medium': option.isWholeOwner }">
                {{ option.label }}
            </span>
            <span class="min-w-0 flex-1 truncate text-small text-text-3">{{ option.line }}</span>
            <span class="flex-none text-small text-text-3">{{ option.note }}</span>
        </BaseButton>
    </li>
</template>
