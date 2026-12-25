<script setup lang="ts">
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import type { AutomationDraftData } from "@generated/types/automation";
import { translate } from "@shared/translate";

/**
 * What else a draft can do, beside its name: run once and be deleted.
 */

// ----------[ Setup ]----------

defineProps<{
    draft: AutomationDraftData;
}>();
</script>

<template>
    <template v-if="draft.canChange">
        <Menu :label="translate('automation.frontend.draft.actions')" align="left">
            <PageActionMenuItem :action="draft.run" />
            <PageActionMenuItem :action="draft.delete" />
        </Menu>
    </template>
</template>
