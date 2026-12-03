<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListPager from "@library/ListPager";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import ListSearch from "@library/ListSearch";
import PageHeader from "@library/PageHeader";
import { computed } from "vue";
import { useListQuery } from "@library/useListQuery";
import type { RulesPage } from "@generated/types/rules";
import RuleReader from "./partials/RuleReader.vue";
import { RULE_STATUS } from "./partials/ruleStatus";

/**
 * The rules: search them, page through them newest first, and read the one chosen beside the list.
 */
const props = defineProps<{ filters: RulesPage["filters"]; rules: NonNullable<RulesPage["rules"]> }>();
const { visit } = useListQuery();

setLayoutProps({ title: "Rules" });

const isAwaitingReview = computed(() => props.rules.rules.some((rule) => rule.status === "proposed"));
</script>

<template>
    <ListReaderLayout :narrow-shows="rules.selected ? 'reader' : 'list'" :back="{ href: '?', label: 'Rules' }">
        <template #top>
            <PageHeader title="Rules" :count="rules.total">
                <template #actions>
                    <ListSearch
                        label="Search rules"
                        :words="filters.q"
                        @search="(words) => visit({ q: words, page: null, rule: null })"
                    />
                </template>
            </PageHeader>
        </template>
        <template #list>
            <template v-if="rules.rules.length === 0 && filters.q.trim() === ''">
                <EmptyState title="No rules yet." />
            </template>
            <template v-else-if="rules.rules.length === 0">
                <EmptyState :title="`No rules match &quot;${filters.q}&quot;.`">
                    <Button size="small" @click="visit({ q: null, page: null, rule: null })">Clear search</Button>
                </EmptyState>
            </template>
            <template v-else>
                <template v-if="!isAwaitingReview">
                    <p class="px-4 py-2 text-small text-text-3">No rules awaiting review</p>
                </template>
                <ul role="list" data-rules>
                    <template v-for="rule in rules.rules" :key="rule.id">
                        <li>
                            <ListRow opens :selected="rule.id === rules.selected?.id" @click="visit({ rule: rule.id })">
                                <template #title>{{ rule.text }}</template>
                                <template #trail>
                                    <span class="text-text-3"
                                        >{{ rule.number }} · {{ RULE_STATUS[rule.status].label }}</span
                                    >
                                </template>
                            </ListRow>
                        </li>
                    </template>
                </ul>
                <ListPager :page="rules.page" :last-page="rules.lastPage" />
            </template>
        </template>
        <template #reader>
            <template v-if="rules.selected">
                <RuleReader :rule="rules.selected" />
            </template>
            <template v-else-if="rules.isSelectionMissing">
                <EmptyState title="This rule does not exist." />
            </template>
            <template v-else>
                <ReaderStart icon="rules" title="Rules" text="A rule holds for every agent until it is removed. Choose one to read it." />
            </template>
        </template>
    </ListReaderLayout>
</template>
