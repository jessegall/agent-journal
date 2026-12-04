<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { IconStatus } from "@components/icon/IconStatusMark.vue";
import Spinner from "@components/feedback/Spinner.vue";

/**
 * A state shown by its icon alone, with its words read only by a screen reader: a spinner while it goes on, a tick once
 * done, and a failure icon in the danger colour; an ended state shows nothing.
 */
defineProps<{ status: IconStatus; label: string }>();
</script>

<template>
    <template v-if="status !== 'ended'">
        <span class="inline-flex shrink-0 items-center" :data-state-icon="status">
            <template v-if="status === 'busy'">
                <Spinner />
            </template>
            <template v-else-if="status === 'done'">
                <Icon name="tick" :size="13" class="text-tone-good" />
            </template>
            <template v-else-if="status === 'failed'">
                <Icon name="alert" :size="13" class="text-danger" />
            </template>
            <span class="sr-only">{{ label }}</span>
        </span>
    </template>
</template>
