<script setup lang="ts">
import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, watch } from "vue";
import { translate } from "@shared/translate";
import CopyField from "./CopyField.vue";

/**
 * The whole link that is open, asked for when it is looked at and kept only while it is shown.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    href: string;
    generation: number;
}>();

// ----------[ State ]----------

const link = ref("");
const isGone = ref(false);
const request = useHttp<Record<string, never>, { link: string | null }>({});
let newest = 0;

// ----------[ Watchers ]----------

watch(() => props.generation, ask, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(forget);

// ----------[ Methods ]----------

async function ask(): Promise<void> {
    const requestNumber = forget();
    const shown = await request.post(props.href).catch(() => null);

    if (requestNumber !== newest) return;

    link.value = shown?.link ?? "";
    isGone.value = shown?.link === null;
}

/** Drops the link and whatever is still on its way, and gives the number of the next request. */
function forget(): number {
    link.value = "";
    isGone.value = false;
    request.cancel();

    return ++newest;
}
</script>

<template>
    <div v-if="link" data-shown-link>
        <CopyField
            :value="link"
            :label="translate('artifacts.frontend.review.link')"
            :copy-label="translate('artifacts.frontend.review.copy')"
        />
    </div>
    <p v-else-if="isGone" class="m-0 text-small text-text-3" data-link-replace-to-see>
        {{ translate("artifacts.frontend.review.replace_to_see") }}
    </p>
</template>
