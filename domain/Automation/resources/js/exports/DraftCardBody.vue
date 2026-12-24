<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { AutomationDraftCardData } from "@generated/types/automation";

/**
 * What stands under the title of a draft on its card: what holds it up or what turning it on approves, and its buttons.
 */

// ----------[ Setup ]----------

defineProps<{
    card: AutomationDraftCardData;
}>();
</script>

<template>
    <div class="flex flex-col gap-2.5 px-3 pt-0.5 pb-3" data-draft-card-body>
        <template v-if="card.line">
            <p class="m-0 text-small wrap-anywhere text-text-3">{{ card.line }}</p>
        </template>
        <template v-for="approval in card.approvals" :key="approval.title">
            <p class="m-0 flex items-center gap-2 text-body text-text" data-draft-approval>
                <Icon :name="approval.icon" :size="14" class="flex-none text-tone-warn" />
                <span class="min-w-0 wrap-anywhere">
                    {{ approval.title }}
                    <span class="text-text-3">{{ approval.line }}</span>
                </span>
            </p>
        </template>
        <div class="flex flex-wrap justify-end gap-2">
            <template v-for="(action, index) in card.actions" :key="action.label">
                <PageActionButton :action="action" :is-primary="index === card.actions.length - 1" size="touch" />
            </template>
        </div>
    </div>
</template>
