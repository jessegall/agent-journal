<script setup lang="ts">
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import type { ChatAutomationHomeData, ChatAutomationReaderData } from "@generated/types/automation";

/**
 * The menu of the page of an automation.
 */

// ----------[ Setup ]----------

defineProps<{
    automationReader: ChatAutomationReaderData;
    automationHome: ChatAutomationHomeData;
}>();
</script>

<template>
    <Menu :label="automationHome.menuLabel" align="left">
        <PageActionMenuItem :action="automationHome.openChat" />
        <template v-if="automationReader.canChange">
            <PageActionMenuItem :action="automationReader.automation.delete" />
        </template>
    </Menu>
</template>
