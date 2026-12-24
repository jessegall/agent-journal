<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { shortMoment } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";

/**
 * When the dashboard was made; in the colour of a warning once a check ended after it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    at: string;
    isOld: boolean;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const time = computed(() => shortMoment(props.at, now.value));
</script>

<template>
    <span
        class="flex flex-none items-center gap-1.5 text-small tabular-nums"
        :class="isOld ? 'text-tone-warn' : 'text-text-3'"
        data-dashboard-made
    >
        <template v-if="isOld"><Icon name="clock" :size="13" /></template>
        {{ translate("plugins.frontend.dashboard.made", { time }) }}
    </span>
</template>
