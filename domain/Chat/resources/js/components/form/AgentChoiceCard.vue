<script setup lang="ts">
import { computed, ref, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import SettingItem from "@components/display/SettingItem.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import ItemAction from "../button/ItemAction.vue";
import type { NewChatAccountData, NewChatFormData } from "@generated/types/chat";

/**
 * The agent of a new chat as the design draws it: a card naming the account it runs on with its model and effort,
 * opening a popover that chooses the account and sets the model and effort.
 */
const props = defineProps<{ form: NewChatFormData; disabled: boolean }>();
const accountId = defineModel<string>("account", { required: true });
const model = defineModel<string>("model", { required: true });
const effort = defineModel<string>("effort", { required: true });

const isOpen = ref(false);
const trigger = useTemplateRef<InstanceType<typeof ItemAction>>("trigger");
const anchor = computed<HTMLElement | null>(() => (trigger.value?.$el as HTMLElement | undefined) ?? null);
const account = computed(() => props.form.accounts.find((choice) => choice.id === accountId.value));
const models = computed(() => (account.value?.models ?? []).map((value) => ({ value, label: value })));
const efforts = computed(() => (account.value?.efforts ?? []).map((value) => ({ value, label: value })));

function chooseAccount(choice: NewChatAccountData): void {
    accountId.value = choice.id;
    model.value = choice.models[0] ?? "";
    effort.value = choice.efforts[0] ?? "";
}
</script>

<template>
    <div data-agent-choice>
        <ItemAction
            ref="trigger"
            appearance="card"
            marked
            aria-haspopup="dialog"
            :expanded="isOpen"
            :disabled="disabled"
            class="gap-2.5 hover:border-border-3"
            data-agent-card
            @click="isOpen = !isOpen"
        >
            <template v-if="account !== undefined">
                <span
                    class="inline-flex size-4 shrink-0 items-center justify-center rounded-badge border border-border-2"
                >
                    <DriverMark :mark="account.mark" :size="11" />
                </span>
                <span class="min-w-0 flex-1 truncate">
                    <span class="text-small text-text" data-agent-runs-as>{{ account.label }}</span>
                    <span class="ml-1.5 text-meta text-text-3" data-agent-settings>{{ model }} · {{ effort }}</span>
                </span>
            </template>
            <Icon name="caret" :size="13" class="flex-none text-text-3" />
        </ItemAction>
        <Popover v-model:open="isOpen" :label="form.agentLabel" :anchor="anchor" :width="360">
            <ListBox size="bare" :label="form.agentLabel" class="py-1">
                <template v-for="choice in form.accounts" :key="choice.id">
                    <MenuItem
                        option
                        :checked="choice.id === accountId"
                        :data-agent-account="choice.id"
                        @click="chooseAccount(choice)"
                    >
                        <template #leading>
                            <span
                                class="inline-flex size-4 shrink-0 items-center justify-center rounded-badge border border-border-2"
                            >
                                <DriverMark :mark="choice.mark" :size="11" />
                            </span>
                        </template>
                        <span class="text-text">{{ choice.label }}</span>
                        <span class="text-meta text-text-3">{{ choice.mark.label }}</span>
                    </MenuItem>
                </template>
                <MenuItem :href="form.addAccountHref" option data-add-account>{{ form.addAccountLabel }}</MenuItem>
            </ListBox>
            <template v-if="account !== undefined">
                <div class="space-y-2 border-t border-line px-3 py-2.5">
                    <SettingItem compact width="short" :title="form.modelLabel" start>
                        <SegmentedControl
                            v-model="model"
                            :label="form.modelLabel"
                            :items="models"
                            class="min-w-0 flex-wrap"
                            data-agent-model
                        />
                    </SettingItem>
                    <SettingItem compact width="short" :title="form.effortLabel">
                        <SegmentedControl
                            v-model="effort"
                            :label="form.effortLabel"
                            :items="efforts"
                            data-agent-effort
                        />
                    </SettingItem>
                </div>
            </template>
        </Popover>
    </div>
</template>
