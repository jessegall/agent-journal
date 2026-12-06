<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import type { BundleListSectionData } from "@generated/types/processes";
import BundleApprovalItem from "./BundleApprovalItem.vue";

/**
 * The module rule bundles waiting for activation, as a native segment of the review list: each at its exact digest, with
 * its rules, activated with its own idempotency key and refusal.
 */
defineProps<BundleListSectionData>();

</script>

<template>
    <TitledSection title="Module bundles waiting" compact aria-label="Module bundles waiting">
        <template v-if="items.length === 0">
            <p class="text-text-3">No module bundle is waiting.</p>
        </template>
        <template v-else>
            <ul class="flex flex-col gap-1">
                <template v-for="bundle in items" :key="`${bundle.module}@${bundle.digest}`">
                    <BundleApprovalItem :bundle="bundle" />
                </template>
            </ul>
        </template>
    </TitledSection>
</template>
