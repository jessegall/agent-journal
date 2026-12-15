<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import Spinner from "@components/feedback/Spinner.vue";
import TextLink from "@components/text/TextLink.vue";
import { duration } from "@shared/format";
import type { UpdateBarData } from "@/generated/types/core";

/**
 * The bar above the settings while the journal updates itself and a few minutes after: a status line with its mark,
 * headline and detail in the tone of the update (working, done, failed), and at the right the three steps with the time
 * taken, the way to the updater's log, or the note that the page reloaded. A done or failed bar closes for the page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    bar: UpdateBarData;
}>();

const TONES = {
    working: { text: "text-tone-work", line: "shadow-[inset_0_2px_0_var(--tone-work)]" },
    done: { text: "text-tone-good", line: "shadow-[inset_0_2px_0_var(--tone-good)]" },
    failed: { text: "text-danger", line: "shadow-[inset_0_2px_0_var(--danger)]" },
};

const TICK_MILLISECONDS = 1000;

// ----------[ State ]----------

const isHidden = ref(false);
const now = ref(Date.now());
const timer = ref<number | null>(null);

// ----------[ Computed ]----------

const tone = computed(() => TONES[props.bar.state]);

const icon = computed<IconName | null>(() => {
    if (props.bar.state === "done") return "tick";

    return props.bar.state === "failed" ? "alert" : null;
});

const isWorking = computed(() => props.bar.state === "working");

const elapsed = computed(() => {
    if (!props.bar.startedAt) return "";

    const milliseconds = Math.max(0, now.value - new Date(props.bar.startedAt).getTime());

    return duration(Math.round(milliseconds / 1000) * 1000);
});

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
            :data-state="bar.state"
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
                <span class="flex-none text-text-3" data-update-elapsed>{{ elapsed }}</span>
            </template>
            <template v-if="bar.logHref">
                <TextLink :href="bar.logHref" variant="quiet" class="flex-none">{{ bar.logLabel }}</TextLink>
            </template>
            <template v-if="bar.state === 'done'">
                <span class="flex-none text-text-3">{{ bar.doneNote }}</span>
            </template>
            <template v-if="!isWorking">
                <IconButton icon="close" size="xs" :label="bar.closeLabel" @click="hide" />
            </template>
        </div>
    </template>
</template>
