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
    record?: Record<string, string>;
}>();

// ----------[ State ]----------

const link = ref("");
const isGone = ref(false);
let newest = 0;

// ----------[ Composables ]----------

const request = useHttp<Record<string, string | number>, { link: string | null }>({});

// ----------[ Watchers ]----------

watch(() => props.generation, ask, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(forget);

// ----------[ Methods ]----------

async function ask(): Promise<void> {
    const requestNumber = forget();
    const { record } = props;

    if (record) request.transform(() => ({ ...record, generation: props.generation }));

    const shown = await request.post(props.href).catch(() => null);

    if (requestNumber !== newest) return;

    link.value = shown?.link ?? "";
    isGone.value = shown?.link === null;
}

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
            :label="translate('core.frontend.share.link.label')"
            :copy-label="translate('core.frontend.share.link.copy')"
        />
    </div>
    <p v-else-if="isGone" class="m-0 text-small text-text-3" data-link-replace-to-see>
        {{ translate("core.frontend.share.link.replace_to_see") }}
    </p>
</template>
