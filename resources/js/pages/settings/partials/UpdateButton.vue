<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import { useAwaitedLook } from "./useAwaitedLook";
import type { ExtensionFetchData, ExtensionUpdateData } from "@/generated/types/core";

/**
 * Fetches the newer version of one extension and opens it, where the yes to it is given.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    update: ExtensionUpdateData;
    extensionFetch: ExtensionFetchData | null;
}>();

// ----------[ State ]----------

const form = useForm({
    asked: "",
});

// ----------[ Composables ]----------

const { awaited, ask } = useAwaitedLook(() => props.extensionFetch);

// ----------[ Computed ]----------

const own = computed(() => (props.extensionFetch?.asked === awaited.value ? props.extensionFetch : null));
const isLooking = computed(() => form.processing || own.value?.state === "looking");

// ----------[ Methods ]----------

function press(): void {
    form.asked = ask();
    form.post(props.update.url, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <template v-if="own?.state === 'missing'">
        <span class="text-small text-danger" role="alert">{{ own.title }}</span>
    </template>
    <template v-if="isLooking">
        <Spinner size="md" />
    </template>
    <template v-else>
        <PrimaryButton size="small" @click="press">{{ update.label }}</PrimaryButton>
    </template>
</template>
