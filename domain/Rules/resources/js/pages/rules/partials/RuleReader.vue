<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import Reader from "@components/reader/Reader.vue";
import Button from "@components/button/Button.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { approve, deny } from "@generated/routes/rules";
import type { RuleView } from "@generated/types/rules";
import { RULE_STATUS } from "./ruleStatus";

/**
 * One rule read in full: its number and state, its text, and Deny and Approve while it waits for review; the server
 * decides at write time whether it may still be reviewed.
 */
defineProps<{ rule: RuleView }>();
</script>

<template>
    <Reader :page="rule.reader" compact data-rule-reader>
        <template #meta>
            <StateBadge :label="RULE_STATUS[rule.status].label" :tone="RULE_STATUS[rule.status].tone" />
        </template>
        <p class="whitespace-pre-wrap text-text">{{ rule.text }}</p>
        <template v-if="rule.canReview">
            <div class="flex gap-2" data-rule-review>
                <Form v-slot="{ processing }" v-bind="deny.form(rule.number)">
                    <Button type="submit" variant="bordered" :pending="processing">Deny</Button>
                </Form>
                <Form v-slot="{ processing }" v-bind="approve.form(rule.number)">
                    <Button type="submit" variant="primary" :pending="processing">Approve</Button>
                </Form>
            </div>
        </template>
    </Reader>
</template>
