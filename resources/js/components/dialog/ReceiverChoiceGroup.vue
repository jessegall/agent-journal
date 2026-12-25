<script setup lang="ts">
import ReceiverChoiceItem from "@components/dialog/ReceiverChoiceItem.vue";
import type { ReceiverGroupData } from "@/generated/types/core";

/**
 * The agents, the users or the projects to choose in a dialog, under their title.
 */

// ----------[ Setup ]----------

defineProps<{
    group: ReceiverGroupData;
    chosen: string[];
    takesSeveral: boolean;
}>();

defineEmits<{
    choose: [value: string];
}>();
</script>

<template>
    <div :role="takesSeveral ? 'group' : 'radiogroup'" :aria-label="group.title" data-receiver-group>
        <p class="m-0 px-2 pt-2 pb-1 text-small text-text-3" aria-hidden="true">{{ group.title }}</p>
        <template v-for="choice in group.choices" :key="choice.value">
            <ReceiverChoiceItem
                :choice="choice"
                :is-chosen="chosen.includes(choice.value)"
                :takes-several="takesSeveral"
                @choose="$emit('choose', choice.value)"
            />
        </template>
    </div>
</template>
