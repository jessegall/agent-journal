<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Input from "@components/form/Input.vue";

/**
 * A name typed in a menu, with the one action under it. The menu gives it the cursor. Enter does it too, and a refusal stands under the field.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    action: string;
    maxlength?: number;
    refusal?: string | null;
    pending?: boolean;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const name = defineModel<string>({ required: true });
</script>

<template>
    <form class="flex flex-col gap-2 p-1.5" data-menu-name-field @submit.prevent="emit('submit')" @keydown.stop.tab>
        <Input v-model="name" :aria-label="label" :placeholder="label" :maxlength="maxlength" autocomplete="off" />
        <template v-if="refusal">
            <p class="m-0 text-small text-danger" role="alert">{{ refusal }}</p>
        </template>
        <PrimaryButton type="submit" size="small" :pending="pending" :disabled="name.trim() === ''">
            {{ action }}
        </PrimaryButton>
    </form>
</template>
