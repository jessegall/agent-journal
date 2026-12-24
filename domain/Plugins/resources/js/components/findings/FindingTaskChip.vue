<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { FindingTaskData } from "@generated/types/plugins";
import { translate } from "@shared/translate";

/**
 * The open task that is about a file with findings, with who has it, which opens it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    task: FindingTaskData;
}>();

// ----------[ Computed ]----------

const label = computed(() =>
    [translate("plugins.frontend.findings.task_number", { number: props.task.number }), props.task.holder]
        .filter(Boolean)
        .join(" · "),
);
</script>

<template>
    <component
        :is="task.href ? Link : 'span'"
        :href="task.href ?? undefined"
        class="inline-flex flex-none items-center gap-1.5 text-small whitespace-nowrap text-tone-work"
        :class="{ 'hover:underline': task.href }"
        data-finding-task
        @click.stop
    >
        <Icon name="todos" :size="13" />
        {{ label }}
    </component>
</template>
