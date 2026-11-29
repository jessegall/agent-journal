<script setup lang="ts">
import { dateTimeWithZone, timeAgo } from '@library/format';
import type { ProjectBindingRowData } from '@generated/types/connections';
import Button from '@library/Button';
import Dialog from '@library/Dialog';
import StateBadge from '@library/StateBadge';
import Toggle from '@library/Toggle';
import { computed, nextTick, ref } from 'vue';
import { bindingLooks } from '../../../bindingLooks';
import TerminalAccess from './TerminalAccess.vue';

/**
 * One connected folder: its project, environment, device and reference, its state, its relay's last contact, and each
 * driver's start command or why Start is not offered. Unless revoked it has a box to choose it and its own Revoke,
 * which asks first; its revoke outcome and terminal sign-ins show under it.
 */
const props = defineProps<{
    binding: ProjectBindingRowData;
    isChosen: boolean;
    isStale: boolean;
    outcome?: string;
    revokeUnconfirmed?: boolean;
    serverTime: string;
}>();

const emit = defineEmits<{
    revoke: [deviceName: string];
    choose: [chosen: boolean];
}>();

const isAsking = ref(false);
const revokeButton = ref<{ $el: HTMLElement } | null>(null);
const cancelButton = ref<{ $el: HTMLElement } | null>(null);

function ask(): void {
    isAsking.value = true;
}

/**
 * Takes the question back and gives focus to the Revoke that asked it.
 */
function takeBack(): void {
    isAsking.value = false;
    void nextTick(() => revokeButton.value?.$el.focus());
}

function confirm(): void {
    isAsking.value = false;
    emit('revoke', deviceName.value);
}

const looks = computed(() => bindingLooks[props.binding.state]);

const shortReference = computed(() => props.binding.id.slice(-6).toUpperCase());

const deviceName = computed(
    () => `${props.binding.machineLabel} ${shortReference.value}`,
);
</script>

<template>
    <li
        :id="`binding-${binding.id}`"
        tabindex="-1"
        class="flex items-start gap-3 border-b border-line px-4 py-3 last:border-b-0"
    >
        <template v-if="binding.state !== 'revoked'">
            <Toggle
                class="mt-1"
                :model-value="isChosen"
                :disabled="isStale"
                :label="`Choose ${binding.projectLabel} on ${deviceName}`"
                @update:model-value="emit('choose', $event)"
            />
        </template>
        <dl class="flex min-w-0 flex-1 flex-col gap-0.5">
            <dt class="sr-only">Project</dt>
            <dd class="truncate font-medium">
                {{ binding.projectLabel }} / {{ binding.environmentLabel }}
            </dd>
            <dt class="sr-only">Device</dt>
            <dd class="truncate text-small text-text-2">
                {{ binding.machineLabel }} · {{ shortReference }}
            </dd>
            <dt class="sr-only">Status</dt>
            <dd class="flex flex-wrap items-center gap-2">
                <StateBadge :label="looks.label" :tone="looks.tone" outlined />
                <span class="text-small text-muted-foreground">{{
                    binding.stateText
                }}</span>
            </dd>
            <dt class="sr-only">Last contact</dt>
            <dd class="text-small text-muted-foreground">
                <template v-if="binding.lastContactAt === null"
                    >Not in contact yet</template
                >
                <template v-else>
                    Last contact
                    <time
                        :datetime="binding.lastContactAt"
                        :title="dateTimeWithZone(binding.lastContactAt)"
                    >
                        {{ timeAgo(binding.lastContactAt, serverTime) }}
                    </time>
                    <span class="sr-only"
                        >, {{ dateTimeWithZone(binding.lastContactAt) }}</span
                    >
                </template>
            </dd>
            <dt class="sr-only">Start</dt>
            <dd>
                <ul class="flex flex-col gap-0.5 text-small">
                    <template v-for="provider in binding.capabilities" :key="provider.driver">
                        <li>
                            <template v-if="provider.canStart">
                                {{ provider.label }}: start it with
                                <code>{{ provider.startCommand }}</code> in the
                                folder
                            </template>
                            <template v-else>
                                <span class="text-muted-foreground"
                                    >{{ provider.label }} unavailable:
                                    {{ provider.unavailableReason }}</span
                                >
                            </template>
                        </li>
                    </template>
                </ul>
            </dd>
            <template v-if="binding.revokedAt !== null">
                <dt class="sr-only">Revoked</dt>
                <dd class="text-small text-muted-foreground">
                    Revoked on the server
                    <time :datetime="binding.revokedAt">{{
                        dateTimeWithZone(binding.revokedAt)
                    }}</time>
                </dd>
            </template>
            <template v-if="outcome">
                <dd class="text-small text-text-2" aria-live="polite">
                    {{ outcome }}
                </dd>
            </template>
            <template v-if="revokeUnconfirmed && binding.state !== 'revoked'">
                <dd>
                    <Button
                        variant="bordered"
                        size="small"
                        :disabled="isStale"
                        @click="emit('revoke', deviceName)"
                        >Retry revoke</Button
                    >
                </dd>
            </template>
            <dt class="sr-only">Terminal access</dt>
            <dd><TerminalAccess :sign-ins="binding.signIns" /></dd>
            <dt class="sr-only">Support record</dt>
            <dd>
                <details class="text-small text-muted-foreground">
                    <summary>
                        Support record of {{ binding.projectLabel }} on
                        {{ binding.machineLabel }}
                    </summary>
                    <ul class="flex flex-col gap-0.5 pt-1">
                        <template v-for="step in binding.supportRecord" :key="`${step.at}-${step.action}`">
                            <li>
                                <time :datetime="step.at">{{
                                    dateTimeWithZone(step.at)
                                }}</time
                                >: {{ step.action }} by {{ step.actor }}, project
                                {{ step.projectId ?? 'not recorded' }}
                            </li>
                        </template>
                    </ul>
                </details>
            </dd>
        </dl>
        <template v-if="binding.state !== 'revoked'">
            <Button
                ref="revokeButton"
                variant="bordered"
                size="small"
                :aria-label="`Revoke connection for ${deviceName}`"
                :disabled="isStale"
                @click="ask"
                >Revoke</Button
            >
            <Dialog
                :open="isAsking"
                :title="`Revoke ${deviceName}?`"
                @close="takeBack"
                @opened="cancelButton?.$el.focus()"
            >
                <p class="text-small">
                    Commands and sessions of {{ binding.projectLabel }} on
                    {{ binding.machineLabel }} stop being accepted at once. The
                    files on that computer stay as they are. A device that is
                    offline now stops when its lease ends.
                </p>
                <template #footer>
                    <Button
                        ref="cancelButton"
                        variant="bordered"
                        @click="takeBack"
                        >Cancel</Button
                    >
                    <Button variant="danger" @click="confirm"
                        >Revoke connection</Button
                    >
                </template>
            </Dialog>
        </template>
    </li>
</template>
