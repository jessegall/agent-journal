<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Tooltip from "@components/display/Tooltip.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";

/**
 * An icon alone in a framed square that floats over the page on a shadow, for a way in that stays at hand beside the
 * content, such as opening a closed panel.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    label: string;
    href?: string;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <Tooltip :text="label">
        <template #default="{ describedBy }">
            <BaseButton
                v-bind="$attrs"
                :href="href"
                :aria-label="label"
                :aria-describedby="describedBy"
                class="inline-flex size-9 items-center justify-center rounded-button border border-border-2 bg-raised text-text-2 shadow-pop transition-colors duration-(--duration-hover) hover:bg-bg-2 hover:text-text focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus"
            >
                <Icon :name="icon" :size="18" />
            </BaseButton>
        </template>
    </Tooltip>
</template>
