<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, onScopeDispose, ref, watch } from 'vue';
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import ResultView from '@/components/framework/ResultView.vue';
import { provideHostProp } from '@/framework/hostProp';
import { provideSlotPath } from '@/framework/slotPath';
import { useViewInstance } from '@/framework/useWindowQuery';
import { bindWindowProp, slotHostIdentity } from '@/framework/windowState';
import type { SlotReference } from '@/generated/types/core';
import type { SlotResult } from '@/generated/types/component-nodes';

const props = defineProps<{ node: SlotReference }>();
const page = usePage();
const delivered = computed(() => page.props[props.node.prop] as SlotResult | undefined);
provideHostProp(props.node.prop);
provideSlotPath(props.node.path);
const instance = useViewInstance();

if (instance !== null) {
    onScopeDispose(bindWindowProp(props.node.prop, instance, props.node.path));
}

const identity = computed(() => instance === null ? '' : slotHostIdentity(instance));
const deliveredIdentity = ref(identity.value);
const result = computed(() => {
    if (deliveredIdentity.value !== identity.value) return undefined;
    if (delivered.value?.status === 'ready' && props.node.resultKey !== undefined
        && delivered.value.data.key !== props.node.resultKey) return undefined;

    return delivered.value;
});
watch(delivered, () => { deliveredIdentity.value = identity.value; }, { flush: 'sync' });

function retry(): void {
    router.reload({ only: [props.node.prop], preserveErrors: true });
}

watch(() => props.node.resultKey, (key) => {
    if (key !== undefined && result.value === undefined) {
        retry();
    }
}, { immediate: true, flush: 'post' });
</script>

<template>
    <ResultView :result="result" @retry="retry">
        <template #content>
            <ComponentView v-if="result?.status === 'ready'" :node="result.data" />
        </template>
    </ResultView>
</template>
