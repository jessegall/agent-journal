<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import LabelledText from "../display/LabelledText.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ScriptTestPanelData } from "@generated/types/scripts";
import { translate } from "@shared/translate";

/**
 * The cases of a test run, each with what it got and what it expected.
 */

// ----------[ Setup ]----------

defineProps<{
    test: ScriptTestPanelData;
}>();

const emit = defineEmits<{
    line: [line: number];
}>();
</script>

<template>
    <ol class="min-h-0 flex-1 overflow-auto">
        <template v-for="(item, index) in test.items" :key="index">
            <li
                class="flex items-start gap-2.5 border-b border-line px-4 py-2.5 text-small last:border-b-0"
                :data-script-test-case="item.hasPassed ? 'passed' : 'failed'"
            >
                <span
                    role="img"
                    :aria-label="item.resultLabel"
                    class="mt-px flex-none"
                    :class="item.hasPassed ? 'text-tone-good' : 'text-danger'"
                >
                    <Icon :name="item.hasPassed ? 'tick' : 'close'" :size="14" />
                </span>
                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <p class="flex flex-wrap items-baseline gap-1.5">
                        <span class="font-mono font-semibold">{{ item.trigger }}</span>
                        <span class="text-text-2">{{ item.situation }}</span>
                    </p>
                    <LabelledText :label="translate('scripts.frontend.reader.test_cases.got')" :text="item.given" />
                    <LabelledText
                        :label="translate('scripts.frontend.reader.test_cases.expected')"
                        :text="item.expected"
                    />
                    <template v-if="item.commands !== ''">
                        <p class="break-words text-badge text-text-3">
                            {{
                                translate("scripts.frontend.reader.test_cases.noted_not_run", {
                                    commands: item.commands,
                                })
                            }}
                        </p>
                    </template>
                </div>
                <template v-for="line in item.lines" :key="line">
                    <SecondaryButton size="small" @click="emit('line', line)">
                        {{ translate("scripts.frontend.reader.test_cases.line", { line }) }}
                    </SecondaryButton>
                </template>
            </li>
        </template>
    </ol>
</template>
