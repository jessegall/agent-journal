<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import LoadingState from "@components/addAccount/LoadingState.vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { PanelState } from "@shared/usePanelVisit";

/**
 * The add-account dialog while its methods, attempts and records are not there yet: the words of the wait, a Retry
 * after a lost read and a plain refusal for a viewer who may not add an account.
 */
defineProps<{ state: PanelState }>();

defineEmits<{ retry: []; close: [] }>();
</script>

<template>
    <Dialog open title="Add an account" @close="$emit('close')">
        <div class="flex min-h-[200px] flex-col justify-center" data-wizard-opening>
            <SwitchCase :value="state">
                <template #loading>
                    <LoadingState>Opening the account sign-in…</LoadingState>
                </template>
                <template #failed>
                    <RetryNotice role="alert" stacked>
                        The account sign-in could not be opened.
                        <template #action>
                            <Button size="small" variant="bordered" data-wizard-retry @click="$emit('retry')"
                                >Retry</Button
                            >
                        </template>
                    </RetryNotice>
                </template>
                <template #unavailable>
                    <RetryNotice role="alert">You may not add an account here.</RetryNotice>
                </template>
            </SwitchCase>
        </div>
    </Dialog>
</template>
