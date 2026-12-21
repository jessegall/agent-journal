<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watchEffect } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import Spinner from "@components/feedback/Spinner.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import { runTime } from "@shared/format";
import type { UpdateBarData } from "@/generated/types/core";

/**
 * The bar above the journal while it updates itself and a few minutes after: a status line with its mark,
 * headline and detail in the tone of the update (working, done, failed), and at the right the three steps with the time
 * taken, the way to the updater's log, or the button that loads the page anew. A done or failed bar closes for the page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    bar: UpdateBarData;
}>();

const emit = defineEmits<{
    reload: [];
}>();

const TONES = {
    working: { text: "text-tone-work", line: "shadow-[inset_0_2px_0_var(--tone-work)]" },
    done: { text: "text-tone-good", line: "shadow-[inset_0_2px_0_var(--tone-good)]" },
    failed: { text: "text-danger", line: "shadow-[inset_0_2px_0_var(--danger)]" },
};

const TICK_MILLISECONDS = 1000;

// ----------[ State ]----------

const isHidden = ref(false);
const hasSeenWork = ref(false);
const now = ref(Date.now());
const timer = ref<number | null>(null);

// ----------[ Computed ]----------

const tone = computed(() => TONES[props.bar.status]);

const icon = computed<IconName | null>(() => {
    if (props.bar.status === "done") return "tick";

    return props.bar.status === "failed" ? "alert" : null;
});

const isWorking = computed(() => props.bar.status === "working");

const elapsed = computed(() => {
    if (!props.bar.startedAt) return "";

    const milliseconds = Math.max(0, now.value - new Date(props.bar.startedAt).getTime());

    return runTime(milliseconds);
});

// A page that was loaded after the update shows the new version already.
const isReloadOffered = computed(() => props.bar.status === "done" && hasSeenWork.value);

// ----------[ Watchers ]----------

watchEffect(noteWork);

// ----------[ Lifecycle ]----------

onMounted(() => {
    timer.value = window.setInterval(tick, TICK_MILLISECONDS);
});

onBeforeUnmount(() => {
    if (timer.value !== null) window.clearInterval(timer.value);
});

// ----------[ Methods ]----------

function tick(): void {
    now.value = Date.now();
}

function noteWork(): void {
    if (isWorking.value) hasSeenWork.value = true;
}

function hide(): void {
    isHidden.value = true;
}

function barClass(number: number): string {
    if (number < props.bar.stepNumber) return "bg-current";

    return number === props.bar.stepNumber ? "bg-current opacity-50" : "bg-border-2";
}
</script>

<template>
    <template v-if="!isHidden">
        <div
            role="status"
            data-update-bar
            :data-status="bar.status"
            class="flex h-8 flex-none items-center gap-2.5 border-b border-line bg-raised px-4 text-small"
            :class="tone.line"
        >
            <span class="flex flex-none items-center" :class="tone.text">
                <template v-if="icon">
                    <Icon :name="icon" size="md" />
                </template>
                <template v-else>
                    <Spinner size="md" />
                </template>
            </span>
            <span class="flex-none truncate font-semibold text-text">{{ bar.headline }}</span>
            <template v-if="bar.detail">
                <span class="min-w-0 truncate text-text-3" data-update-detail>{{ bar.detail }}</span>
            </template>
            <span class="flex-1" />
            <template v-if="isWorking">
                <span class="flex flex-none items-center gap-1" :class="tone.text">
                    <template v-for="(name, index) in bar.steps" :key="name">
                        <i
                            data-step-bar
                            class="block h-[3px] w-[18px] rounded-[2px]"
                            :class="barClass(index + 1)"
                            :title="name"
                        />
                    </template>
                </span>
                <span class="flex-none text-text-3">{{ bar.stepLabel }}</span>
                <span class="flex-none text-text-3 tabular-nums" data-update-elapsed>{{ elapsed }}</span>
            </template>
            <template v-if="bar.logAction">
                <PageActionButton :action="bar.logAction" class="flex-none" />
            </template>
            <template v-if="isReloadOffered">
                <GhostButton size="small" class="flex-none" data-update-reload @click="emit('reload')">
                    {{ bar.reloadLabel }}
                </GhostButton>
            </template>
            <template v-if="!isWorking">
                <CloseButton size="xs" :label="bar.closeLabel" @click="hide" />
            </template>
        </div>
    </template>
</template>
