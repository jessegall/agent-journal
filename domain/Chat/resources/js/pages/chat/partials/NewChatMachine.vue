<script setup lang="ts">
import { translate } from "@shared/translate";

// ----------[ Setup ]----------

defineProps<{
    machines: string[];
    disabled: boolean;
}>();

const machine = defineModel<string>({ required: true });
</script>

<template>
    <label class="flex items-center gap-2 text-sm text-text-3">
        {{ translate("chat.frontend.new_chat.machine") }}
        <select v-model="machine" class="input h-8" :disabled="disabled">
            <option value="">{{ translate("chat.frontend.new_chat.server") }}</option>
            <option v-for="name in machines" :key="name" :value="name">{{ name }}</option>
        </select>
    </label>
</template>
