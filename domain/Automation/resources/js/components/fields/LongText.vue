<script setup lang="ts">
import { nextTick, onMounted, ref, useTemplateRef, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Textarea from "@components/form/Textarea.vue";
import { translate } from "@shared/translate";

/**
 * The words an automation works with, as tall as they are. A long text shows its first lines until somebody opens it.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

defineOptions({
    inheritAttrs: false,
});

const words = defineModel<string>({ required: true });

const TALLEST = 320;

// ----------[ State ]----------

const field = useTemplateRef<InstanceType<typeof Textarea>>("field");
const isLong = ref(false);
const isOpen = ref(false);

// ----------[ Watchers ]----------

watch(words, () => nextTick(measure));

// ----------[ Lifecycle ]----------

onMounted(measure);

// ----------[ Methods ]----------

function measure(): void {
    isLong.value = (field.value?.element?.scrollHeight ?? 0) > TALLEST;
}

function open(): void {
    isOpen.value = true;
}
</script>

<template>
    <div class="relative" :class="{ 'max-h-60 overflow-hidden': isLong && !isOpen }" data-long-text>
        <Textarea
            v-bind="$attrs"
            ref="field"
            v-model="words"
            :rows="1"
            bare
            size="body"
            :aria-label="label"
            :placeholder="label"
            class="block field-sizing-content min-h-6 w-full leading-6! pointer-coarse:text-[16px]!"
            :class="{ 'min-h-21.5': words === '' }"
            @focus="open"
        />
        <template v-if="isLong && !isOpen">
            <div
                class="absolute inset-x-0 bottom-0 flex h-19 items-end justify-center bg-linear-to-t from-raised from-45% to-transparent"
            >
                <SecondaryButton size="touch" class="bg-raised" data-show-all @click="open">
                    {{ translate("automation.frontend.draft.show_all") }}
                </SecondaryButton>
            </div>
        </template>
    </div>
</template>
