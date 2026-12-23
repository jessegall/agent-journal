<script setup lang="ts">
import { computed } from "vue";
import Field from "@components/form/Field.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import type { Limit } from "@generated/types/automation";

/**
 * How often an automation may run at most, whatever sets it off.
 */

// ----------[ Setup ]----------

defineProps<{
    error?: string;
}>();

const limit = defineModel<Limit>({ required: true });

const LIMITS: { value: Limit; label: string }[] = [
    { value: "none", label: translate("automation.frontend.limit.none") },
    { value: "hourly", label: translate("automation.frontend.limit.hourly") },
    { value: "daily", label: translate("automation.frontend.limit.daily") },
    { value: "once", label: translate("automation.frontend.limit.once") },
];

// ----------[ Computed ]----------

const hint = computed(() => (limit.value === "once" ? translate("automation.frontend.limit.hint_once") : null));
</script>

<template>
    <Field
        v-slot="{ id, describedBy, invalid }"
        :label="translate('automation.frontend.limit.label')"
        :hint="hint"
        :error="error"
    >
        <SegmentedControl
            :id="id"
            v-model="limit"
            :label="translate('automation.frontend.limit.label')"
            :items="LIMITS"
            :aria-describedby="describedBy"
            :aria-invalid="invalid"
            data-limit
        />
    </Field>
</template>
