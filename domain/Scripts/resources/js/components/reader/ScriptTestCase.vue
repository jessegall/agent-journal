<script setup lang="ts">
import IconBlock from "@components/display/IconBlock.vue";
import Icon from "@components/icon/Icon.vue";
import LabelledText from "../display/LabelledText.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ScriptTestItemData } from "@generated/types/scripts";
import { translate } from "@shared/translate";

/**
 * One case of a test run: whether it passed, what it got and what it expected, and the lines it points to.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ScriptTestItemData;
}>();

const emit = defineEmits<{
    line: [line: number];
}>();
</script>

<template>
    <li
        class="border-b border-line px-4 py-2.5 text-small last:border-b-0"
        :data-script-test-case="item.hasPassed ? 'passed' : 'failed'"
    >
        <IconBlock>
            <template #icon>
                <span
                    role="img"
                    :aria-label="item.resultLabel"
                    :class="item.hasPassed ? 'text-tone-good' : 'text-danger'"
                >
                    <Icon :name="item.hasPassed ? 'tick' : 'close'" :size="14" />
                </span>
            </template>
            <p class="flex flex-wrap items-baseline gap-1.5">
                <span class="font-mono font-semibold">{{ item.trigger }}</span>
                <span class="text-text-2">{{ item.situation }}</span>
            </p>
            <LabelledText :label="translate('scripts.frontend.reader.test_cases.got')" :text="item.given" />
            <LabelledText :label="translate('scripts.frontend.reader.test_cases.expected')" :text="item.expected" />
            <template v-if="item.commands !== ''">
                <p class="break-words text-badge text-text-3">
                    {{
                        translate("scripts.frontend.reader.test_cases.noted_not_run", {
                            commands: item.commands,
                        })
                    }}
                </p>
            </template>
            <template #end>
                <template v-for="line in item.lines" :key="line">
                    <SecondaryButton size="small" @click="emit('line', line)">
                        {{ translate("scripts.frontend.reader.test_cases.line", { line }) }}
                    </SecondaryButton>
                </template>
            </template>
        </IconBlock>
    </li>
</template>
