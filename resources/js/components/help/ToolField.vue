<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import ShapePills from "@components/help/ShapePills.vue";
import { chosenShape, pathOfField } from "@components/help/toolCall";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { useToolShapes } from "@/composables/toolShapes";
import { translate } from "@shared/translate";
import type { ToolFieldData } from "@/generated/types/core";

/**
 * A field of a tool: its name, what it holds, whether a call needs it, what it is for and the values it allows, with the
 * fields inside it below, along a line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    field: ToolFieldData;
    parentPath: string;
}>();

// ----------[ State ]----------

const isOpen = ref(props.field.isRequired);

// ----------[ Composables ]----------

const shapes = useToolShapes();

// ----------[ Computed ]----------

const path = computed(() => pathOfField(props.parentPath, props.field.name));
const shape = computed(() => chosenShape(props.field, path.value, shapes.value));
const folds = computed(() => props.field.fields.length > 0);
const innerFields = computed(() => shape.value?.fields ?? props.field.fields);
const areInnerShown = computed(() => !folds.value || isOpen.value);

const chosenLabel = computed({
    get: () => shape.value?.label ?? "",
    set: (label) => (shapes.value = { ...shapes.value, [path.value]: label }),
});

// ----------[ Methods ]----------

function toggle(): void {
    if (folds.value) isOpen.value = !isOpen.value;
}
</script>

<template>
    <li data-tool-field>
        <div class="flex flex-col border-b border-line pt-3 pb-2.75 max-[760px]:py-3.25">
            <div class="flex min-h-5 items-center gap-2.5">
                <span class="min-w-0 font-mono text-body [overflow-wrap:anywhere] text-text max-[760px]:text-[14px]">
                    {{ field.name }}
                </span>
                <component
                    :is="folds ? BaseButton : 'span'"
                    :aria-expanded="folds ? isOpen : undefined"
                    class="flex items-center gap-1.5 text-small text-text-3 max-[760px]:text-body"
                    :class="{ 'hover:text-text focus-visible:outline-2 focus-visible:outline-focus': folds }"
                    @click="toggle"
                >
                    {{ field.typeLabel }}
                    <template v-if="folds">
                        <Icon name="chevron" :size="10" :class="{ 'rotate-90': isOpen }" />
                    </template>
                </component>
                <template v-if="field.isRequired">
                    <span class="ml-auto flex-none text-small font-medium text-text max-[760px]:text-body">
                        {{ translate("core.frontend.help.required") }}
                    </span>
                </template>
            </div>
            <template v-if="field.description">
                <p
                    class="tool-text m-0 mt-1 text-body leading-5 text-text-2 max-[760px]:text-[14px]"
                    v-html="field.description"
                />
            </template>
            <template v-if="field.values.length > 0">
                <ul class="m-0 flex list-none flex-wrap gap-1.25 p-0 pt-1.75">
                    <template v-for="value in field.values" :key="value">
                        <li class="rounded-badge bg-chip px-1.75 font-mono text-small leading-5 text-text">
                            {{ value }}
                        </li>
                    </template>
                </ul>
            </template>
            <template v-if="field.choices.length > 0">
                <ShapePills v-model="chosenLabel" :label="field.name" :shapes="field.choices" />
            </template>
        </div>
        <template v-if="innerFields.length > 0">
            <FoldRegion :is-open="areInnerShown">
                <ul
                    class="m-0 ml-1.25 flex list-none flex-col border-l border-border-2 p-0 pl-3.5 max-[760px]:ml-0.75 max-[760px]:pl-2.5"
                >
                    <template v-for="inner in innerFields" :key="`${shape?.label}-${inner.name}`">
                        <ToolField :field="inner" :parent-path="path" />
                    </template>
                </ul>
            </FoldRegion>
        </template>
    </li>
</template>
