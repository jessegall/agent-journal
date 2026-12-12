<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import { useHostedActions } from "@/composables/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as a button; a plain link when all it does is go to its address.
 */
withDefaults(defineProps<{ action: PageActionData; variant?: "bordered" | "primary" }>(), { variant: "bordered" });

const { linkOf, choose } = useHostedActions();
</script>

<template>
    <template v-if="linkOf(action)">
        <Button size="small" :variant="variant" :href="linkOf(action)" @click.stop>
            <template v-if="action.icon"><Icon :name="action.icon" :size="12" /></template>{{ action.label }}
        </Button>
    </template>
    <template v-else>
        <Button size="small" :variant="variant" @click.stop.prevent="choose(action)">
            <template v-if="action.icon"><Icon :name="action.icon" :size="12" /></template>{{ action.label }}
        </Button>
    </template>
</template>
