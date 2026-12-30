<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Textarea from "@components/form/Textarea.vue";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import type { IntegrationChangeDecisionData } from "@generated/types/integrations";

/**
 * The buttons that refuse a prepared change or allow it once, with a field for why it is refused, for the one who may
 * decide it while it waits.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    decision: IntegrationChangeDecisionData;
}>();

const REASON_LABEL = translate("integrations.frontend.change_decision.reason");

// ----------[ State ]----------

const form = useForm({
    reason: "",
});

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function refuse(): void {
    const href = props.decision.refuse?.href;

    if (href) form.post(href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <template v-if="decision.allow && decision.refuse">
        <div class="flex w-full flex-col gap-2">
            <Textarea
                v-model="form.reason"
                class="field-sizing-content resize-none! min-h-8.5! py-1.5!"
                :rows="1"
                :placeholder="REASON_LABEL"
                :aria-label="REASON_LABEL"
                data-change-reason
            />
            <template v-if="form.errors.reason">
                <FieldNote tone="error">{{ form.errors.reason }}</FieldNote>
            </template>
            <div class="flex justify-end gap-2">
                <SecondaryButton
                    class="@max-[480px]:h-10"
                    size="small"
                    :pending="form.processing"
                    :disabled="form.processing"
                    data-change-refuse
                    @click="refuse"
                >
                    {{ decision.refuse.label }}
                </SecondaryButton>
                <PrimaryButton
                    class="@max-[480px]:h-10"
                    size="small"
                    :disabled="form.processing"
                    data-change-allow
                    @click="choose(decision.allow)"
                >
                    {{ decision.allow.label }}
                </PrimaryButton>
            </div>
        </div>
    </template>
</template>
