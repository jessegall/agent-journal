<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import NameBlock from "@components/Text/NameBlock.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import { factoryReset } from "@/routes/settings";
import type { SettingsPage } from "@shared/CoreTypes";
import ReaderHeader from "./ReaderHeader.vue";

const { labels } = defineProps<{ labels: NonNullable<SettingsPage["factoryReset"]> }>();
const asking = ref(false);
const requested = ref(false);
const form = useForm({});

function close(): void {
    if (!form.processing) asking.value = false;
}

function reset(): void {
    form.post(factoryReset().url, {
        preserveScroll: true,
        only: ["factoryReset"],
        onSuccess: () => {
            requested.value = true;
            asking.value = false;
        },
    });
}
</script>

<template>
    <section class="flex flex-col gap-6 p-4" data-setting-reader="system">
        <ReaderHeader :title="labels.heading" />
        <div class="flex flex-col gap-2">
            <h3 class="pl-0.5 text-[10.5px] font-semibold tracking-wider text-danger uppercase">{{ labels.group }}</h3>
            <div class="flex items-center gap-3 rounded-card border border-danger-line bg-bg p-4">
                <span v-if="requested" class="grid size-8 shrink-0 place-items-center rounded-field border border-danger-line bg-danger-soft text-danger">
                    <Spinner />
                </span>
                <ListItemIcon v-else name="refresh" tone="danger" />
                <NameBlock role="status">
                    <template #title><span class="text-card font-semibold">{{ requested ? labels.requestedTitle : labels.title }}</span></template>
                    <template #subline>{{ requested ? labels.requestedDescription : labels.description }}</template>
                </NameBlock>
                <Button v-if="!requested" variant="danger" data-factory-reset @click="asking = true">
                    <template #icon><Icon name="refresh" :size="13" /></template>
                    {{ labels.action }}
                </Button>
            </div>
        </div>
        <Dialog :open="asking" :title="labels.question" :alert-description="labels.warning"
            initial-focus="[data-factory-reset-cancel]" @close="close">
            <template #mark><Icon name="warning" :size="16" /></template>
            <template #footer>
                <Button variant="bordered" :disabled="form.processing" data-factory-reset-cancel @click="close">{{ labels.cancel }}</Button>
                <Button variant="danger-solid" :disabled="form.processing" :aria-busy="form.processing" data-factory-reset-confirm @click="reset">
                    <template v-if="form.processing" #icon><Spinner class="size-3" /></template>
                    {{ labels.confirm }}
                </Button>
            </template>
        </Dialog>
    </section>
</template>
