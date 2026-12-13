<script setup lang="ts">
import { computed, useSlots } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import { setupSlide } from "@/layouts/setupSlide";
import type { SetupStepLayoutData } from "@generated/types/core";

/**
 * The buttons at the end of a setup step: Back, what the page puts after it, and the way on.
 */
const props = defineProps<{
    layout: SetupStepLayoutData;
    isForm: boolean;
    isPending: boolean;
    isDisabled: boolean;
    pendingLabel?: string;
}>();
const emit = defineEmits<{ primary: [] }>();

const slots = useSlots();
const back = computed(() => props.layout.back);
const primary = computed(() => props.layout.primary);
const hasActions = computed(() => primary.value !== undefined || slots.actions !== undefined);
// Back alone never takes a place of its own: it sits below the column, so a page without a way on keeps its height.
const buttonBarClasses = computed(() => {
    if (!hasActions.value) return "absolute top-full left-0 mt-5";

    return props.layout.isCentred ? "w-full justify-center" : "w-full";
});

function pressPrimary(): void {
    if (props.isForm) return;

    emit("primary");
}
</script>

<template>
    <template v-if="hasActions || back !== undefined">
        <div class="flex items-center gap-2" :class="buttonBarClasses" data-setup-actions>
            <template v-if="back !== undefined">
                <Button
                    variant="ghost"
                    :disabled="isPending"
                    data-setup-back
                    @click="setupSlide.goBack(back.href ?? '')"
                >
                    <template #icon><Icon name="chevron-back" :size="14" /></template>
                    {{ back.label }}
                </Button>
            </template>
            <slot name="leading" />
            <template v-if="hasActions && !layout.isCentred">
                <span class="flex-1" />
            </template>
            <slot name="actions" />
            <template v-if="primary !== undefined">
                <Button
                    variant="primary"
                    :type="isForm ? 'submit' : 'button'"
                    :pending="isPending"
                    :disabled="isDisabled"
                    :aria-label="isPending ? pendingLabel : undefined"
                    data-setup-action
                    @click="pressPrimary"
                >
                    {{ primary.label }}
                </Button>
            </template>
        </div>
    </template>
</template>
