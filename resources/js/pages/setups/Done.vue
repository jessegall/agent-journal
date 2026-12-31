<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import WhereCards from "@components/list/WhereCards.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { DoneSetupPage } from "@generated/types/core";

/**
 * The last step of the first account: the greeting, and where the first chat runs.
 */

// ----------[ Setup ]----------

const props = defineProps<DoneSetupPage>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @primary="router.visit(props.nextHref)">
        <template v-if="where">
            <WhereCards
                :terminals="where.terminals"
                :card="where.elsewhere"
                @terminal="router.visit(where.terminalHref)"
                @elsewhere="router.visit(where.elsewhereHref)"
            />
            <template v-if="where.lookAround.href">
                <GhostButton
                    class="self-start"
                    size="small"
                    :href="{ url: where.lookAround.href, method: 'post' }"
                    data-look-around
                >
                    <Icon name="eye" :size="14" />
                    {{ where.lookAround.label }}
                </GhostButton>
            </template>
        </template>
    </SetupStepPageLayout>
</template>
