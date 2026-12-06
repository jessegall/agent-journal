<script setup lang="ts">
import { computed, ref, watch } from "vue";
import Meter from "@components/display/Meter.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import type { SettingItemView } from "@shared/CoreTypes";

const props = defineProps<{ item: SettingItemView; cores: number; memory: number }>();
const emit = defineEmits<{ save: [value: string] }>();
const value = ref(props.item.text ?? "");
watch(() => props.item.text, text => { value.value = text ?? ""; });

const isCpu = computed(() => props.item.key.endsWith("_cpu"));
const capacity = computed(() => isCpu.value ? props.cores : props.memory);
const minimum = computed(() => props.item.key === "journal_memory" ? 2 : 1);
const step = computed(() => isCpu.value ? 0.5 : 1);
const amount = computed(() => Number(value.value));
const excessive = computed(() => amount.value > capacity.value);
const share = computed(() => Math.round(amount.value / capacity.value * 100));
const tone = computed(() => {
    if (excessive.value) return "danger";
    return share.value > 75 ? "warn" : "brand";
});
const hint = computed(() => excessive.value ? "More than this computer has" : props.item.description);
const fieldId = computed(() => `limit-${props.item.key}`);

function save(): void {
    if (excessive.value || amount.value < minimum.value || amount.value % step.value !== 0) return;
    if (amount.value !== Number(props.item.text)) emit("save", value.value);
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-3 px-4 py-3">
        <Icon :name="isCpu ? 'chip' : 'ram'" :size="16" class="text-text-3" />
        <div class="min-w-0 flex-1">
            <label :for="fieldId" class="block text-field text-text">{{ item.label }}</label>
            <p :id="`${fieldId}-hint`" class="text-small" :class="excessive ? 'text-danger' : 'text-text-3'">{{ hint }}</p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <Meter :label="`${item.label}, share of this computer`" :value="share" :value-text="`${share}%`"
                :width="88" size="md" :tone="tone" />
            <span class="w-8.5 text-right text-badge tabular-nums" :class="excessive ? 'text-danger' : 'text-text-3'">{{ share }}%</span>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            <Input :id="fieldId" v-model="value" numeric :min="minimum" :step="step" :invalid="excessive"
                :aria-describedby="`${fieldId}-hint`" @change="save" @keydown.enter.prevent="save" />
            <span class="w-8.5 text-small text-text-3">{{ isCpu ? "cores" : "GB" }}</span>
        </div>
    </div>
</template>
