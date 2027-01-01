<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { DemoStep } from "@generated/types/demos";

/**
 * The two steps of a demo that starts: the one it is in turns, the one behind it is ticked.
 */

// ----------[ Setup ]----------

defineProps<{
    step: DemoStep;
}>();
</script>

<template>
    <ul class="mt-4 flex flex-col gap-2 text-left text-body">
        <li class="flex items-center gap-3" :class="step === 'starting' ? 'text-text' : 'text-text-3'">
            <span
                v-if="step === 'starting'"
                class="size-3 animate-spin rounded-full border border-border-2 border-t-text motion-reduce:animate-none"
            />
            <Icon v-else name="tick" :size="14" class="text-tone-good" />
            {{ translate("demos.frontend.open.starting") }}
        </li>
        <li class="flex items-center gap-3" :class="step === 'checking' ? 'text-text' : 'text-text-3'">
            <span
                v-if="step === 'checking'"
                class="size-3 animate-spin rounded-full border border-border-2 border-t-text motion-reduce:animate-none"
            />
            <span v-else class="size-3" />
            {{ translate("demos.frontend.open.checking") }}
        </li>
    </ul>
</template>
