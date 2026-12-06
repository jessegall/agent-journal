<script setup lang="ts">
import { router, useProp } from "@inertiajs/vue3";
import { computed, onMounted, onScopeDispose, ref, watch } from "vue";
import type { PhaseTaskPageData } from "@generated/types/plans";
import Button from "@components/button/Button.vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";
import PhaseTaskList from "./PhaseTaskList.vue";

const props = defineProps<{ number: string; revision?: number }>();
const emit = defineEmits<{ ended: [] }>();
const path = `phaseTasks.phase${props.number}`;
const { value: page } = useProp<PhaseTaskPageData>(path);
const failed = ref(false);
const announced = ref(false);
let cancelRead: (() => void) | undefined;

function showFailure(): false {
    failed.value = true;

    return false;
}

const parameters = computed(() => ({
    data: { phase: props.number, revision: page.value?.revision ?? props.revision ?? 0 },
    preserveErrors: true,
    onHttpException: showFailure,
    onNetworkError: showFailure,
}));

function read(revision = props.revision ?? 0): void {
    cancelRead?.();
    failed.value = false;
    router.reload({
        only: [path],
        reset: [path],
        data: { phase: props.number, revision },
        preserveUrl: true,
        preserveErrors: true,
        onCancelToken: (token) => (cancelRead = token.cancel),
        onFinish: () => (cancelRead = undefined),
        onHttpException: showFailure,
        onNetworkError: showFailure,
    });
}

/** Whether the tasks read are of an older revision of the phase than its heading shows, as after a reorder. */
function isBehindHeading(): boolean {
    return props.revision !== undefined && page.value !== undefined && page.value.revision !== props.revision;
}

watch(page, (current) => {
    if (current?.isRevisionChanged === true) {
        announced.value = true;
        read(current.revision);
    }
});
watch(
    () => props.revision,
    () => {
        if (isBehindHeading()) read();
    },
);
onMounted(() => {
    if (page.value === undefined || isBehindHeading()) {
        read();

        return;
    }

    if (page.value.isRevisionChanged) read(page.value.revision);
});
onScopeDispose(() => cancelRead?.());
</script>

<template>
    <p v-if="announced" role="status" class="sr-only">The tasks of phase {{ number }} were reloaded.</p>
    <PhaseTaskList
        v-if="page && !page.isRevisionChanged"
        :key="page.revision"
        :page="page"
        :path="path"
        :phase-name="`phase ${number}`"
        :parameters="parameters"
        @ended="emit('ended')"
    />
    <RetryNotice v-if="failed">
        These tasks could not be read.
        <template #action>
            <Button size="small" variant="bordered" @click="read(page?.revision)">Retry</Button>
        </template>
    </RetryNotice>
</template>
