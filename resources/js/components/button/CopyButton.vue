<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import { copyText, type CopyResult } from "@shared/clipboard";
import { computed, onBeforeUnmount, ref, watch } from "vue";

const props = withDefaults(
    defineProps<{ text: string | null; label: string; caption?: string; terminal?: boolean }>(),
    { caption: "Copy", terminal: false },
);
const emit = defineEmits<{ copied: []; refused: [] }>();
defineOptions({ inheritAttrs: false });

const FEEDBACK_MS = 2000;
const result = ref<CopyResult | "ready">("ready");
const word = computed(() => ({ ready: props.caption, copied: "Copied", refused: "Not copied" })[result.value]);
const icons = { ready: "copy", copied: "tick", refused: "alert" } as const;
const icon = computed(() => icons[result.value]);
let resetTimer: ReturnType<typeof setTimeout> | undefined;
let attempt = 0;

function reset(): void {
    attempt++;
    clearTimeout(resetTimer);
    result.value = "ready";
}

function showCopy(): void {
    result.value = "ready";
}

async function copy(): Promise<void> {
    const text = props.text;

    if (text === null) {
        return;
    }

    const current = ++attempt;
    const outcome = await copyText(text);

    if (current !== attempt) {
        return;
    }

    result.value = outcome;
    clearTimeout(resetTimer);
    resetTimer = setTimeout(showCopy, FEEDBACK_MS);

    if (outcome === "copied") {
        emit("copied");
    } else {
        emit("refused");
    }
}

watch(() => props.text, reset);
onBeforeUnmount(reset);
</script>

<template>
    <span class="inline-flex">
        <Button
            v-bind="$attrs"
            variant="bare"
            type="button"
            class="inline-flex h-5 items-center justify-center rounded-control px-1.25 text-badge whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus disabled:opacity-45"
            :class="terminal ? 'text-term-text hover:bg-white/10' : 'text-text-3 hover:bg-hover hover:text-text'"
            :aria-label="label"
            :disabled="text === null"
            @click="copy"
        >
            <Transition
                mode="out-in"
                enter-active-class="transition-opacity duration-100 motion-reduce:transition-none"
                leave-active-class="transition-opacity duration-100 motion-reduce:transition-none"
                enter-from-class="opacity-0"
                leave-to-class="opacity-0"
            >
                <span :key="result" class="inline-flex items-center gap-1">
                    <Icon :name="icon" :size="13" />
                    {{ word }}
                </span>
            </Transition>
        </Button>
        <span class="sr-only" role="status">{{ result === "ready" ? "" : word }}</span>
    </span>
</template>
