<script setup lang="ts">
import { computed, ref, watch } from "vue";
import QuietSelect from "@components/form/QuietSelect.vue";
import Toggle from "@components/form/Toggle.vue";
import type { ProjectPluginReviewFormData, ReviewChoiceData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";
import { usePluginSend } from "../composables/pluginSend";

/**
 * Whether an agent may review the checks of a project, on which account, with which model and effort and for how long,
 * with what it is sent. A choice counts once the switch is on.
 */

// ----------[ Types ]----------

type Choice = Pick<ProjectPluginReviewFormData, "account" | "model" | "effort" | "time">;
type ChoiceLine = { key: keyof Choice; label: string; options: ReviewChoiceData[] };

// ----------[ Setup ]----------

const props = defineProps<{
    review: ProjectPluginReviewFormData;
}>();

// ----------[ State ]----------

const chosen = ref<Choice>(choiceOf(props.review));

// ----------[ Composables ]----------

const send = usePluginSend();

// ----------[ Computed ]----------

const account = computed(() => props.review.accounts.find(({ value }) => value === chosen.value.account));

const lines = computed<ChoiceLine[]>(() => [
    { key: "account", label: translate("plugins.frontend.plugin_review.account"), options: props.review.accounts },
    { key: "model", label: translate("plugins.frontend.plugin_review.model"), options: account.value?.models ?? [] },
    { key: "effort", label: translate("plugins.frontend.plugin_review.effort"), options: account.value?.efforts ?? [] },
    { key: "time", label: translate("plugins.frontend.plugin_review.time"), options: props.review.times },
]);

// ----------[ Watchers ]----------

watch(
    () => props.review,
    (saved) => (chosen.value = choiceOf(saved)),
);

// ----------[ Methods ]----------

function choiceOf({ account: accountId, model, effort, time }: ProjectPluginReviewFormData): Choice {
    return { account: accountId, model, effort, time };
}

function save(isAllowed: boolean): void {
    send(props.review.href, { isAllowed, ...chosen.value });
}

function choose(key: keyof Choice, value: string): void {
    const other = key === "account" ? props.review.accounts.find((offered) => offered.value === value) : undefined;

    chosen.value = { ...chosen.value, ...(other && { model: other.model, effort: other.effort }), [key]: value };

    if (props.review.isAllowed) save(true);
}
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_review.title')">
        <template #aside>
            <Toggle
                :label="translate('plugins.frontend.plugin_review.title')"
                :model-value="review.isAllowed"
                data-plugin-review
                @update:model-value="save"
            />
        </template>
        <div class="divide-y divide-line text-field text-text">
            <template v-for="line in lines" :key="line.key">
                <div class="flex min-h-11.5 items-center gap-3">
                    <span class="min-w-0 flex-1">{{ line.label }}</span>
                    <QuietSelect
                        :label="line.label"
                        :options="line.options"
                        :model-value="chosen[line.key]"
                        :data-plugin-review-choice="line.key"
                        @update:model-value="choose(line.key, $event)"
                    />
                </div>
            </template>
            <div class="flex min-h-11.5 items-center gap-3">
                <span class="min-w-0 flex-1">{{ translate("plugins.frontend.plugin_review.sent") }}</span>
                <span class="text-text-3">{{ translate("plugins.frontend.plugin_review.sent_data") }}</span>
            </div>
        </div>
    </PluginSection>
</template>
