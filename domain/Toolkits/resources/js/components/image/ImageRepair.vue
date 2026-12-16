<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import type { ImageRepairData } from "@/generated/types/toolkits";

/**
 * What can be done about an image that is not whole: Retry, the way back to the Save before, and under Details what was
 * printed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    repair: ImageRepairData;
}>();

defineEmits<{
    restore: [number: number];
}>();

// ----------[ State ]----------

const isRetrying = ref(false);
const isOpen = ref(false);

// ----------[ Methods ]----------

function retry(): void {
    router.post(
        props.repair.retryHref,
        { version: props.repair.version },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (isRetrying.value = true),
            onFinish: () => (isRetrying.value = false),
        },
    );
}
</script>

<template>
    <div data-image-repair>
        <div class="flex flex-wrap gap-2">
            <SecondaryButton :pending="isRetrying" data-image-retry @click="retry">
                {{ translate("toolkits.frontend.image.retry") }}
            </SecondaryButton>
            <template v-if="repair.earlierSave">
                <GhostButton data-image-earlier @click="$emit('restore', repair.earlierSave)">
                    {{ translate("toolkits.frontend.image.earlier", { number: repair.earlierSave }) }}
                </GhostButton>
            </template>
            <template v-if="repair.output">
                <GhostButton :aria-expanded="isOpen" data-image-details @click="isOpen = !isOpen">
                    {{ translate("toolkits.frontend.image.details") }}
                </GhostButton>
            </template>
        </div>
        <template v-if="isOpen">
            <pre
                class="mt-3.5 max-h-80 overflow-auto rounded-field bg-term px-3 py-2.5 font-mono text-badge whitespace-pre-wrap text-term-text"
                data-image-output
                v-text="repair.output"
            />
        </template>
    </div>
</template>
