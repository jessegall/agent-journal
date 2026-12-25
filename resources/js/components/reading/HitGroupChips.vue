<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { translate } from "@shared/translate";
import type { ReadingHitGroupData } from "@/generated/types/core";

/**
 * The parts a search looked in, each with how much it found there; one shows that part alone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    groups: ReadingHitGroupData[];
}>();

const openGroup = defineModel<string>({ required: true });

// ----------[ Computed ]----------

const chips = computed(() => {
    const filled = props.groups.filter(({ hits }) => hits.length > 0);
    const total = filled.reduce((sum, { hits }) => sum + hits.length, 0);

    return [
        { key: "", label: translate("core.frontend.reading.all"), count: total },
        ...filled.map(({ label, hits }) => ({ key: label, label, count: hits.length })),
    ];
});
</script>

<template>
    <div class="-ml-0.5 flex gap-0.5 overflow-x-auto max-[760px]:-mx-1" data-hit-group-chips>
        <template v-for="chip in chips" :key="chip.key">
            <BaseButton
                :aria-pressed="chip.key === openGroup"
                class="flex h-7 flex-none items-center gap-1.25 rounded-full px-3 text-body text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-pressed:bg-sel aria-pressed:font-medium aria-pressed:text-text max-[760px]:h-8 max-[760px]:text-[14px]"
                @click="openGroup = chip.key"
            >
                {{ chip.label }}
                <span class="font-normal text-text-3 tabular-nums">{{ chip.count }}</span>
            </BaseButton>
        </template>
    </div>
</template>
