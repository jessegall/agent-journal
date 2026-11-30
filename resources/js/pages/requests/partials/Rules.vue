<script setup lang="ts">
import type { RequestsPartialsRules } from '@/generated/types/processes';

defineProps<{ node: RequestsPartialsRules }>();
</script>

<template>
    <section class="flex flex-col gap-2" aria-label="Rules">
        <h2 class="text-heading">Rules</h2>
        <p v-if="node.rows.length === 0" class="text-text-3">The project has no rule of its own yet.</p>
        <ul v-else class="flex flex-col gap-2">
            <li v-for="row in node.rows" :key="row.id">
                <strong>{{ row.ruleId }} ({{ row.owner }}) revision {{ row.revision }}</strong>
                <p>{{ row.state }} · {{ row.reason }}</p>
            </li>
        </ul>
    </section>
</template>
