<script setup lang="ts">
import { computed } from "vue";
import SliderTrack from "@components/form/SliderTrack.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * One slider of the Resources section. Without a value of the user it stands at the calculated one and says so; with
 * one it has a dot before its name, a mark at the calculated value, and a button that goes back to it.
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
        scale?: [least: number, most: number] | null;
        warnFrom?: number | null;
        disabled?: boolean;
    }>(),
    {
        note: "",
        scale: null,
        warnFrom: null,
        disabled: false,
    },
);

const chosen = defineModel<number | null>({ required: true });

// ----------[ Computed ]----------

const isOwn = computed(() => chosen.value !== null && chosen.value !== props.calculated);

const value = computed({
    get: () => {
        const most = props.stops[props.stops.length - 1] ?? props.calculated;

        return Math.min(chosen.value ?? props.calculated, most);
    },
    set: (stop: number) => {
        chosen.value = stop === props.calculated ? null : stop;
    },
});

const valueText = computed(() => props.write(value.value));

// ----------[ Methods ]----------

function goBack(): void {
    chosen.value = null;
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
                <button
                    type="button"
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
                </button>
            </template>
            <template v-else>
                <span class="text-small text-text-4">
                    {{ translate("core.frontend.pages.settings.resources.calculated") }}
                </span>
            </template>
            <span class="text-text tabular-nums">{{ valueText }}</span>
        </div>
        <SliderTrack
            v-model="value"
            :label="label"
            :value-text="valueText"
            :stops="stops"
            :scale="scale"
            :mark="isOwn ? calculated : null"
            :warn-from="warnFrom"
            :disabled="disabled"
        />
        <template v-if="note">
            <p class="text-small text-text-4" data-resource-note>{{ note }}</p>
        </template>
    </div>
</template>
