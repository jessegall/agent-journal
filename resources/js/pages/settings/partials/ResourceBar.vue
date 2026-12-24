<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { gigabytes } from "./resourceDivision";

/**
 * How the memory of the computer is divided, on the same scale as the slider above it: a bar with a part for each, a
 * thin line below it for what is in use now, and the amounts.
 */

// ----------[ Types ]----------

export type ResourcePart = {
    key: "journal" | "agents" | "free" | "others";
    label: string;
    size: number;
    inUse: number | null;
    isShort?: boolean;
};

// ----------[ Setup ]----------

const props = defineProps<{
    parts: ResourcePart[];
}>();

const COLOURS: Record<ResourcePart["key"], string> = {
    journal: "bg-text-2",
    agents: "bg-text-4",
    free: "border border-border-3",
    others: "bg-border-2",
};

// ----------[ Computed ]----------

const whole = computed(() => props.parts.reduce((sum, part) => sum + part.size, 0));

const used = computed(() => {
    let start = 0;

    return props.parts.flatMap((part) => {
        const left = start;
        start += part.size;

        return part.inUse === null
            ? []
            : [{ key: part.key, left: shareOf(left), width: shareOf(Math.min(part.inUse, part.size)) }];
    });
});

const description = computed(() => props.parts.map((part) => `${part.label} ${amountOf(part.size)}`).join(", "));

// ----------[ Methods ]----------

function shareOf(size: number): string {
    return whole.value === 0 ? "0%" : `${(size / whole.value) * 100}%`;
}

function amountOf(size: number): string {
    return translate("core.frontend.pages.settings.resources.gigabytes", { amount: gigabytes(size) });
}
</script>

<template>
    <div class="mx-4 mt-1" data-resource-bar>
        <div class="flex h-4 overflow-hidden rounded" role="img" :aria-label="description">
            <template v-for="part in parts" :key="part.key">
                <span
                    class="block border-r-2 border-bg bg-clip-padding last:border-r-0"
                    :style="{ width: shareOf(part.size) }"
                >
                    <span class="block h-full" :class="[COLOURS[part.key], { 'rounded-xs': part.key === 'free' }]" />
                </span>
            </template>
        </div>
        <div class="relative mt-0.75 h-0.75" aria-hidden="true">
            <template v-for="line in used" :key="line.key">
                <span
                    class="absolute top-0 h-0.75 rounded-full bg-text-4"
                    :style="{ left: line.left, width: line.width }"
                />
            </template>
        </div>
        <ul class="mt-2.5 grid grid-cols-2 gap-x-4 gap-y-3 @2xl/page:grid-cols-4">
            <template v-for="part in parts" :key="part.key">
                <li
                    class="grid grid-cols-[10px_1fr] content-start items-center gap-x-2 text-small text-text-3"
                    :data-resource-part="part.key"
                >
                    <span class="size-2.5 rounded-[3px]" :class="COLOURS[part.key]" />
                    <span class="truncate">{{ part.label }}</span>
                    <span
                        class="col-start-2 flex items-center gap-1.25 text-[13px] font-medium tabular-nums"
                        :class="part.isShort ? 'text-tone-warn' : 'text-text'"
                    >
                        <template v-if="part.isShort">
                            <Icon name="warning" :size="13" />
                        </template>
                        {{ amountOf(part.size) }}
                    </span>
                    <template v-if="part.inUse !== null">
                        <span class="col-start-2 text-[11px] text-text-4 tabular-nums">
                            {{
                                translate("core.frontend.pages.settings.resources.in_use", {
                                    amount: gigabytes(part.inUse),
                                })
                            }}
                        </span>
                    </template>
                </li>
            </template>
        </ul>
    </div>
</template>
