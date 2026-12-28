<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SliderTrack from "@components/form/SliderTrack.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import ResourceNumber from "./ResourceNumber.vue";
import { NO_LIMIT } from "./resourceDivision";

/**
 * One slider of the Resources section. Without a value of the user it stands at the calculated one and says so; with
 * one it has a dot before its name, a mark at the calculated value, and a button that goes back to it. The slider ends at
 * what is advised, or one stop further at no limit; what is chosen past the advised end turns yellow.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        note?: string;
        stops: number[];
        calculated: number;
        write: (value: number) => string;
        writeCalculated: (value: number) => string;
        writeNumber: (value: number) => string;
        read: (text: string) => number | null;
        scale?: [least: number, most: number] | null;
        warnFrom?: number | null;
        endsWithoutLimit?: boolean;
        disabled?: boolean;
    }>(),
    {
        note: "",
        scale: null,
        warnFrom: null,
        endsWithoutLimit: false,
        disabled: false,
    },
);

const chosen = defineModel<number | null>({ required: true });

// ----------[ Computed ]----------

const isOwn = computed(() => chosen.value !== null && chosen.value !== props.calculated);

const value = computed({
    get: () => chosen.value ?? props.calculated,
    set: (stop: number) => {
        chosen.value = stop === props.calculated ? null : stop;
    },
});

const advised = computed(() => props.stops[props.stops.length - 1] ?? props.calculated);
const isUnlimited = computed(() => props.endsWithoutLimit && value.value === NO_LIMIT);
const isOver = computed(() => isUnlimited.value || value.value > advised.value);
const numberStops = computed(() => (value.value > advised.value ? [...props.stops, value.value] : props.stops));
const unlimitedStop = computed(() => (numberStops.value[numberStops.value.length - 1] ?? props.calculated) + 1);

const shownStops = computed(() =>
    props.endsWithoutLimit ? [...numberStops.value, unlimitedStop.value] : numberStops.value,
);

const place = computed({
    get: () => (isUnlimited.value ? unlimitedStop.value : value.value),
    set: (stop: number) => {
        value.value = props.endsWithoutLimit && stop === unlimitedStop.value ? NO_LIMIT : stop;
    },
});

const valueText = computed(() =>
    isUnlimited.value ? translate("core.frontend.pages.settings.resources.no_limit") : props.write(value.value),
);

// ----------[ Methods ]----------

function goBack(): void {
    chosen.value = null;
}

function take(text: string): void {
    const typed = props.read(text);

    if (typed !== null) value.value = typed;
}
</script>

<template>
    <div class="relative px-2 py-1.5 text-field" :class="{ 'opacity-45': disabled }" data-resource-slider>
        <template v-if="isOwn">
            <span class="absolute top-3 -left-1 size-1.5 rounded-full bg-brand" data-resource-own />
        </template>
        <div class="flex h-5 items-center gap-2.5">
            <span class="min-w-0 flex-1 truncate text-text-3">{{ label }}</span>
            <template v-if="isOwn">
                <BaseButton
                    class="relative -mr-1 inline-flex h-5 cursor-pointer items-center gap-1.25 rounded-md px-1.5 text-small text-text-3 tabular-nums after:absolute after:inset-x-0 after:-inset-y-1.5 hover:bg-hover hover:text-text"
                    :title="translate('core.frontend.pages.settings.resources.back_to_calculated')"
                    :disabled="disabled"
                    data-resource-reset
                    @click="goBack"
                >
                    <Icon name="reset" :size="13" />
                    {{
                        translate("core.frontend.pages.settings.resources.calculated_value", {
                            value: writeCalculated(calculated),
                        })
                    }}
                </BaseButton>
            </template>
            <template v-else>
                <span class="text-small text-text-4">
                    {{ translate("core.frontend.pages.settings.resources.calculated") }}
                </span>
            </template>
            <ResourceNumber
                :label="label"
                :text="valueText"
                :written="isUnlimited ? '' : writeNumber(value)"
                :is-over="isOver"
                :disabled="disabled"
                @typed="take"
            />
        </div>
        <SliderTrack
            v-model="place"
            :label="label"
            :value-text="valueText"
            :stops="shownStops"
            :scale="scale"
            :mark="isOwn ? calculated : null"
            :warn-from="warnFrom ?? (isOver ? advised : null)"
            :disabled="disabled"
        />
        <template v-if="isOver">
            <p class="text-small text-tone-warn" role="status" data-resource-over>
                {{ translate("core.frontend.pages.settings.resources.advised", { value: writeCalculated(advised) }) }}
            </p>
        </template>
        <template v-else-if="note">
            <p class="text-small text-text-4" data-resource-note>{{ note }}</p>
        </template>
    </div>
</template>
