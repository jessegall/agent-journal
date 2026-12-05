<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import EmptyState from "@components/feedback/EmptyState.vue";
import Reader from "@components/reader/Reader.vue";
import Button from "@components/button/Button.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { approve, deny } from "@generated/routes/rules";
import type { ListPageLayoutData } from "@shared/CoreTypes";
import type { RuleView } from "@generated/types/rules";
import { RULE_STATUS } from "./ruleStatus";

/**
 * One rule read in full: its number and state, its text, and Deny and Approve while it waits for review; the server
 * decides at write time whether it may still be reviewed. A rule that is gone shows the page's start notice.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ target?: RuleView; layout: ListPageLayoutData }>();
</script>

<template>
    <template v-if="!target">
        <template v-if="layout.start"><EmptyState :icon="layout.start.icon" :title="layout.start.title" :text="layout.start.text" /></template>
    </template>
    <template v-else>
        <Reader :page="target.reader" compact data-rule-reader>
            <template #meta>
                <StateBadge :label="RULE_STATUS[target.status].label" :tone="RULE_STATUS[target.status].tone" />
            </template>
            <p class="whitespace-pre-wrap text-text">{{ target.text }}</p>
            <template v-if="target.canReview">
                <div class="flex gap-2" data-rule-review>
                    <Form v-slot="{ processing }" v-bind="deny.form(target.number)">
                        <Button type="submit" variant="bordered" :pending="processing">Deny</Button>
                    </Form>
                    <Form v-slot="{ processing }" v-bind="approve.form(target.number)">
                        <Button type="submit" variant="primary" :pending="processing">Approve</Button>
                    </Form>
                </div>
            </template>
        </Reader>
    </template>
</template>
