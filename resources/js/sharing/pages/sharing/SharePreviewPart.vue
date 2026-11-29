<script setup lang="ts">
import type { SharePreviewData } from '@generated/types/sharing';
import { useForm } from '@inertiajs/vue3';
import Button from '@library/Button';
import { withChoice } from '@library/choices';
import FormErrors from '@library/FormErrors';
import Select from '@library/Select';
import Toggle from '@library/Toggle';
import { formSendingHooks } from '@library/usePageChanges';
import { computed, ref } from 'vue';
import UpdateLiveShareButton from './partials/UpdateLiveShareButton.vue';

/**
 * The share preview's choices: which linked records go with the shared one, Save preview, and the confirmations of a
 * saved preview into a new share, an approved proposal or an updated live share. A confirmation sent again for the same
 * saved preview, address and duration carries the same Idempotency-Key, and nothing is sent while one is on its way.
 */
const props = defineProps<SharePreviewData>();
// A new object per answer, as the window's data prop was.
const data = computed(() => ({ ...props }));

const form = useForm({
    selected:
        data.value.savedPreview?.selectedIds ??
        data.value.candidates
            .filter((candidate) => candidate.isShared)
            .map((candidate) => candidate.id),
});

/**
 * Puts a linked record in the share or takes it out.
 */
function choose(id: string, isChosen: boolean): void {
    form.selected = withChoice(form.selected, id, isChosen);
}

function save(): void {
    form.post(
        `/sharing/${encodeURIComponent(data.value.rootReference)}/previews`,
        { preserveScroll: true, ...formSendingHooks() },
    );
}

const durations = [
    { label: '1 hour', minutes: 60 },
    { label: '1 day', minutes: 1440 },
    { label: '7 days', minutes: 10080 },
    { label: '30 days', minutes: 43200 },
] as const;

const minutes = ref<number>(10080);

const confirm = useForm({ previewId: '', previewDigest: '', minutes: 10080 });
const confirmationKeys = new Map<string, string>();

/**
 * One key for one confirmation: the same saved preview sent to the same address for the same duration.
 */
function keyOf(previewId: string, url: string, duration: number): string {
    const confirmation = `${previewId} ${url} ${duration}`;
    const known = confirmationKeys.get(confirmation) ?? crypto.randomUUID();
    confirmationKeys.set(confirmation, known);

    return known;
}

function confirmTo(url: string): void {
    const saved = data.value.savedPreview;

    if (saved === undefined || confirm.processing) {
        return;
    }

    confirm.previewId = saved.id;
    confirm.previewDigest = saved.digest;
    confirm.minutes = minutes.value;
    confirm.post(url, {
        headers: { 'Idempotency-Key': keyOf(saved.id, url, minutes.value) },
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <section class="flex flex-col gap-2" aria-label="Linked records">
            <template v-if="data.candidates.length === 0">
                <p>No linked record can be shared with it.</p>
            </template>
            <template v-for="candidate in data.candidates" :key="candidate.id">
                <label class="flex items-center gap-2">
                    <Toggle
                        :model-value="form.selected.includes(candidate.id)"
                        :label="`Share ${candidate.title} with it`"
                        @update:model-value="choose(candidate.id, $event)"
                    />
                    <span>{{ candidate.title }}</span>
                    <span class="text-muted-foreground">Linked</span>
                    <template v-if="!candidate.isShared">
                        <span class="text-muted-foreground">Not shared yet</span>
                    </template>
                </label>
            </template>
        </section>
        <template v-if="data.savedPreview">
            <section class="flex flex-col gap-2" aria-label="Confirm">
                <template v-if="data.liveShare === undefined">
                    <label class="flex items-center gap-2">
                        <span>Share for</span>
                        <Select
                            v-model="minutes"
                            :options="durations.map((duration) => ({ value: duration.minutes, label: duration.label }))"
                        />
                    </label>
                </template>
                <div class="flex flex-wrap gap-2">
                    <template v-if="data.liveShare === undefined">
                        <Button
                            type="button"
                            :disabled="confirm.processing"
                            @click="
                                confirmTo(
                                    `/sharing/${encodeURIComponent(data.rootReference)}/shares`,
                                )
                            "
                            >Share</Button
                        >
                    </template>
                    <template v-else>
                        <UpdateLiveShareButton
                            :live-share="data.liveShare"
                            :processing="confirm.processing"
                            @confirm-to="confirmTo"
                        />
                    </template>
                    <template
                        v-for="proposal in data.openProposals"
                        :key="proposal.id"
                    >
                        <Button
                            type="button"
                            :disabled="confirm.processing"
                            @click="
                                confirmTo(
                                    `/sharing/shares/${proposal.id}/approval`,
                                )
                            "
                            >Approve proposal {{ proposal.number }}</Button
                        >
                    </template>
                </div>
                <FormErrors :errors="confirm.errors" />
            </section>
        </template>
        <form class="flex gap-2" @submit.prevent="save">
            <Button
                type="submit"
                :pending="form.processing"
                :disabled="form.processing"
                >Save preview</Button
            >
            <FormErrors :errors="form.errors" />
        </form>
    </div>
</template>
