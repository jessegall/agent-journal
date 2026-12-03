<script setup lang="ts">
import EmptyState from "@library/EmptyState";
import ListPageLayout from "@library/ListPageLayout";
import type { ListPageItem, ListPageSearch } from "@library/listPageConfig";
import { computed } from "vue";
import { useListQuery } from "@library/useListQuery";
import type { RulesPage } from "@generated/types/rules";
import RuleReader from "./partials/RuleReader.vue";
import { RULE_STATUS } from "./partials/ruleStatus";

/**
 * The rules: search them, page through them newest first, and read the one chosen beside the list.
 */
const props = defineProps<{ filters: RulesPage["filters"]; rules: NonNullable<RulesPage["rules"]> }>();
const { hrefFor, visit } = useListQuery();

type RuleRow = NonNullable<RulesPage["rules"]>["rules"][number];

const isAwaitingReview = computed(() => props.rules.rules.some((rule) => rule.status === "proposed"));
const search = computed<ListPageSearch>(() => ({
    label: "Search rules",
    words: props.filters.q,
    run: (words) => visit({ q: words, page: null, rule: null }),
}));

function rowOf(rule: RuleRow): ListPageItem {
    return {
        key: rule.id,
        label: rule.text,
        subline: `Rule ${rule.number} · ${RULE_STATUS[rule.status].label}`,
        href: hrefFor({ rule: rule.id }),
    };
}
</script>

<template>
    <ListPageLayout
        title="Rules"
        :items="rules.rules"
        :row-of="rowOf"
        :selected-key="rules.selected?.id"
        list-href="?"
        :is-reader-shown="Boolean(rules.selected)"
        :search="search"
        :note="isAwaitingReview ? null : 'No rules awaiting review'"
        :pager="{ page: rules.page, lastPage: rules.lastPage }"
        :empty="{ icon: 'rules', title: 'No rules yet', text: 'A rule holds for every agent until it is removed.' }"
        :start="{
            icon: 'rules',
            title: 'Rules',
            text: 'A rule holds for every agent until it is removed. Choose one to read it.',
        }"
        data-rules
    >
        <template v-if="rules.selected" #reader><RuleReader :rule="rules.selected" /></template>
        <template v-else-if="rules.isSelectionMissing" #reader><EmptyState title="This rule does not exist." /></template>
    </ListPageLayout>
</template>
