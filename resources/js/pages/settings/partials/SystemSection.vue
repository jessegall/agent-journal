<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { ref, useId } from "vue";
import Button from "@components/button/Button.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Scrim from "@components/dialog/Scrim.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import { factoryReset } from "@/routes/settings";
import type { FactoryResetLabels } from "@generated/types/core";
import ReaderHeader from "./ReaderHeader.vue";

const { labels } = defineProps<{ labels: FactoryResetLabels }>();
const asking = ref(false);
const requested = ref(false);
const form = useForm({});
const titleId = useId();
const descriptionId = useId();

function close(): void {
    if (!form.processing) asking.value = false;
}

function reset(): void {
    form.post(factoryReset().url, {
        preserveScroll: true,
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
                <div class="min-w-0 flex-1" role="status">
                    <h4 class="text-card font-semibold">{{ requested ? labels.requestedTitle : labels.title }}</h4>
                    <p class="text-small text-text-2">{{ requested ? labels.requestedDescription : labels.description }}</p>
                </div>
                <Button v-if="!requested" variant="danger" data-factory-reset @click="asking = true">
                    <template #icon><Icon name="refresh" :size="13" /></template>
                    {{ labels.action }}
                </Button>
            </div>
        </div>
        <DialogRoot :open="asking" position="top-180" initial-focus="[data-factory-reset-cancel]" @close="close">
            <Scrim @close="close" />
            <div
                role="alertdialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                :aria-describedby="descriptionId"
                tabindex="-1"
                class="relative z-(--z-dialog) mx-4 w-full max-w-[400px] overflow-hidden rounded-card border border-border-2 bg-raised shadow-(--shadow-window) outline-none"
            >
                <div class="flex items-start gap-3.5 p-5">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full border border-danger-line bg-danger-soft text-danger">
                        <Icon name="warning" :size="16" />
                    </span>
                    <div class="flex flex-col gap-1">
                        <h2 :id="titleId" class="text-base font-semibold">{{ labels.question }}</h2>
                        <p :id="descriptionId" class="text-field text-text-2">{{ labels.warning }}</p>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-line bg-bg-2 px-5 py-3">
                    <Button variant="bordered" :disabled="form.processing" data-factory-reset-cancel @click="close">{{ labels.cancel }}</Button>
                    <Button variant="danger-solid" :disabled="form.processing" :aria-busy="form.processing" data-factory-reset-confirm @click="reset">
                        <template v-if="form.processing" #icon><Spinner class="size-3" /></template>
                        {{ labels.confirm }}
                    </Button>
                </div>
            </div>
        </DialogRoot>
    </section>
</template>
