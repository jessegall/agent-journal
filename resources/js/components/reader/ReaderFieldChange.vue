<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import Input from "@components/form/Input.vue";
import type { FieldChangeData } from "@/generated/types/core";

/**
 * A value of a record that is changed where it stands: saved with Enter or once you leave it. Escape puts the old one
 * back, and a refusal stands under it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    value: string;
    change: FieldChangeData;
}>();

// ----------[ State ]----------

const words = ref(props.value);
const refusal = ref<string | null>(null);

// ----------[ Watchers ]----------

watch(() => props.value, putBack);

// ----------[ Methods ]----------

function putBack(): void {
    words.value = props.value;
    refusal.value = null;
}

function leave(event: KeyboardEvent): void {
    if (event.currentTarget instanceof HTMLElement) event.currentTarget.blur();
}

function save(): void {
    const given = words.value.trim();

    if (given === props.value) return putBack();

    router.post(
        props.change.href,
        { [props.change.name]: given },
        {
            async: true,
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => (refusal.value = null),
            onError: (errors) => (refusal.value = Object.values(errors)[0] ?? null),
        },
    );
}
</script>

<template>
    <div class="min-w-0">
        <Input
            v-model="words"
            bare
            :aria-label="label"
            :aria-invalid="refusal !== null || undefined"
            autocomplete="off"
            class="-mx-1.5 rounded-control px-1.5 hover:bg-hover focus:bg-bg-2"
            data-reader-field-change
            @keydown.enter.prevent="leave"
            @keydown.esc.stop.prevent="putBack"
            @blur="save"
        />
        <template v-if="refusal">
            <p class="m-0 text-small text-danger" role="alert">{{ refusal }}</p>
        </template>
    </div>
</template>
