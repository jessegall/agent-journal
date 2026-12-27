<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Tooltip from "@components/display/Tooltip.vue";
import type { EarlierInstallPartData } from "@generated/types/projects";

/**
 * One folder of an earlier install: what it holds, its day and its size. A press shows its name in Docker under it, as
 * hovering does.
 */

// ----------[ Setup ]----------

defineProps<{
    part: EarlierInstallPartData;
}>();

// ----------[ State ]----------

const isNamed = ref(false);

// ----------[ Methods ]----------

function turn(): void {
    isNamed.value = !isNamed.value;
}
</script>

<template>
    <div class="relative" data-install-part>
        <BaseButton
            class="flex h-10 w-full items-center gap-3 rounded-field pr-20 pl-12.5 text-left text-small hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:h-12 pointer-coarse:pr-22"
            :aria-expanded="isNamed"
            @click="turn"
        >
            <span class="min-w-0 flex-1 truncate text-text-2">
                <Tooltip :text="part.rawName" side="below">{{ part.name }}</Tooltip>
            </span>
            <span class="flex-none text-text-3 tabular-nums">{{ part.day }}</span>
            <span class="w-14 flex-none text-right text-text-3 tabular-nums">{{ part.size }}</span>
        </BaseButton>
        <span class="absolute top-1/2 right-2 -translate-y-1/2">
            <PageActionButton :action="part.deletion" is-neutral />
        </span>
    </div>
    <template v-if="isNamed">
        <p class="pr-4 pb-2 pl-12.5 font-mono text-meta wrap-anywhere text-text-3" data-raw-name>{{ part.rawName }}</p>
    </template>
</template>
