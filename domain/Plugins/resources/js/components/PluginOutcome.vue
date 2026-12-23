<script setup lang="ts">
import { computed } from "vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import type { CheckRunState, PluginOutcomeData } from "@generated/types/plugins";
import PluginElapsed from "./PluginElapsed.vue";

/**
 * How a check stands, in one large mark and word with a few words under it: how long it runs, or what it came to.
 */

// ----------[ Types ]----------

type Look = { icon: IconName; mark: string; words: string };

// ----------[ Setup ]----------

const props = defineProps<{
    outcome: PluginOutcomeData;
    startedAt: string | null;
}>();

const LOOKS: Record<CheckRunState, Look> = {
    queued: { icon: "clock", mark: "border-border-3 text-text-3", words: "text-text" },
    running: { icon: "clock", mark: "border-transparent text-tone-work", words: "text-text" },
    passed: { icon: "tick", mark: "border-tone-good text-tone-good", words: "text-text" },
    findings: { icon: "flag", mark: "border-brand bg-brand text-on-brand", words: "text-text" },
    incomplete: { icon: "alert", mark: "border-dashed border-tone-warn text-tone-warn", words: "text-tone-warn" },
    failed: { icon: "close", mark: "border-danger text-danger", words: "text-danger" },
    cancelled: { icon: "dash", mark: "border-border-3 text-text-3", words: "text-text" },
};

const UNAVAILABLE: Look = { icon: "lock", mark: "border-border-3 text-text-3", words: "text-text" };

// ----------[ Computed ]----------

const look = computed(() => (props.outcome.isUnavailable ? UNAVAILABLE : LOOKS[props.outcome.state]));
const isRunning = computed(() => props.outcome.state === "running");
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-3.5 px-4 pt-5 pb-4 @min-[700px]:px-6"
        role="status"
        :data-plugin-outcome="outcome.state"
    >
        <span class="grid size-11 flex-none place-items-center rounded-full border-[1.5px]" :class="look.mark">
            <template v-if="isRunning"><Spinner size="lg" /></template>
            <template v-else><Icon :name="look.icon" :size="20" /></template>
        </span>
        <div class="min-w-0 flex-1">
            <h1 class="m-0 text-xl font-semibold" :class="look.words">{{ outcome.label }}</h1>
            <p class="m-0 text-small wrap-anywhere text-text-3">
                <template v-if="isRunning && startedAt">
                    <PluginElapsed :since="startedAt" />
                    <template v-if="outcome.lines.length > 0">{{ " · " }}</template>
                </template>
                {{ outcome.lines.join(" · ") }}
            </p>
        </div>
    </div>
</template>
