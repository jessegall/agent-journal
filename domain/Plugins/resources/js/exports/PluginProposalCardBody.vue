<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { PluginProposalCardData } from "@generated/types/plugins";

/**
 * What stands under the name of a plugin an agent proposed: why, where it comes from, what it may do more, and the
 * buttons of an owner who decides.
 */

// ----------[ Setup ]----------

defineProps<{
    card: PluginProposalCardData;
}>();
</script>

<template>
    <div class="flex flex-wrap items-end gap-x-4 gap-y-2.5 px-3 pt-2.5 pb-3" data-plugin-proposal>
        <div class="min-w-0 flex-1 basis-56 text-small wrap-anywhere">
            <p class="text-text-2" data-proposal-reason>{{ card.proposal.reason }}</p>
            <p class="mt-1 text-text-3" data-proposal-source>{{ card.proposal.source }}</p>
            <template v-if="card.proposal.rights.length > 0">
                <p class="mt-1 text-text-3" data-proposal-rights>{{ card.proposal.rights.join(" · ") }}</p>
            </template>
            <template v-for="notice in card.proposal.notices" :key="notice">
                <p class="mt-1 text-tone-warn" data-proposal-notice>{{ notice }}</p>
            </template>
        </div>
        <span class="flex flex-wrap gap-2">
            <template v-if="card.proposal.refuse">
                <PageActionButton :action="card.proposal.refuse" data-proposal-refuse />
            </template>
            <template v-if="card.proposal.review">
                <PageActionButton :action="card.proposal.review" data-proposal-review />
            </template>
            <template v-if="card.proposal.load">
                <PageActionButton :action="card.proposal.load" is-primary data-proposal-load />
            </template>
            <template v-if="card.proposal.approve">
                <PageActionButton :action="card.proposal.approve" is-primary data-proposal-approve />
            </template>
        </span>
    </div>
</template>
