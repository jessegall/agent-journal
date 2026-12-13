<script setup lang="ts">
import { computed } from "vue";
import { type AgentState, agentStateWords } from "@components/display/agentState";
import DriverIcon from "@components/icon/DriverIcon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { DriverMarkData } from "@generated/types/core";

/**
 * The mark of an agent's driver, as the design draws it, named by the driver's label: it breathes while the agent
 * works, greys while it idles, waits or failed, and carries a badge while it waits or after it failed. It is 11 px inside
 * a small avatar, 12 px in a tab and 16 px in rows and a large avatar.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        mark: DriverMarkData | null;
        size?: 11 | 12 | 16;
        state?: AgentState;
    }>(),
    {
        size: 16,
        state: undefined,
    },
);

// ----------[ Computed ]----------

const driverName = computed(() => props.mark?.label ?? "");
const label = computed(() => (props.state === undefined ? driverName.value : agentStateWords[props.state]));
const title = computed(() => (props.state === undefined ? driverName.value : `${driverName.value} · ${label.value}`));
</script>

<template>
    <span
        class="relative inline-flex text-text"
        :title="title"
        role="img"
        :aria-label="label"
        :data-agent-state="state"
    >
        <span
            class="inline-flex"
            :class="{
                'mark-breathing': state === 'working',
                'text-text-3 opacity-50 grayscale': state === 'idle' || state === 'waiting' || state === 'failed',
            }"
        >
            <DriverIcon :mark="mark" :size="size === 16 ? 16 : 12" />
        </span>
        <template v-if="state">
            <SwitchCase :value="state">
                <template #waiting>
                    <span
                        aria-hidden="true"
                        class="absolute -right-[3px] -bottom-[3px] size-[7px] bg-tone-warn [clip-path:polygon(50%_0,100%_100%,0_100%)]"
                        data-mark-badge="waiting"
                    />
                </template>
                <template #failed>
                    <span
                        aria-hidden="true"
                        class="absolute -right-[2px] -bottom-[2px] size-1.5 rounded-full bg-danger shadow-[0_0_0_1.5px_var(--bg)]"
                        data-mark-badge="failed"
                    />
                </template>
            </SwitchCase>
        </template>
    </span>
</template>
