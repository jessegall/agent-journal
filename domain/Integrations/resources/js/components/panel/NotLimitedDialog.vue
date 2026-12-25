<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import DialogBody from "@components/dialog/DialogBody.vue";
import DialogFooter from "@components/dialog/DialogFooter.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import DialogPanel from "@components/dialog/DialogPanel.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Scrim from "@components/dialog/Scrim.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * What the list of a chat does not close, and where a key itself can be limited.
 */

// ----------[ Setup ]----------

defineProps<{
    open: boolean;
}>();

defineEmits<{
    close: [];
}>();

const KEY_PAGE = "https://github.com/settings/personal-access-tokens/new";

const LINES: { name: string; line: string }[] = [
    {
        name: translate("integrations.frontend.chat_panel.not_limited.terminals"),
        line: translate("integrations.frontend.chat_panel.not_limited.terminals_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.files"),
        line: translate("integrations.frontend.chat_panel.not_limited.files_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.public"),
        line: translate("integrations.frontend.chat_panel.not_limited.public_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.forks"),
        line: translate("integrations.frontend.chat_panel.not_limited.forks_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.linked"),
        line: translate("integrations.frontend.chat_panel.not_limited.linked_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.fixes"),
        line: translate("integrations.frontend.chat_panel.not_limited.fixes_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.workflows"),
        line: translate("integrations.frontend.chat_panel.not_limited.workflows_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.renamed"),
        line: translate("integrations.frontend.chat_panel.not_limited.renamed_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.added_integration"),
        line: translate("integrations.frontend.chat_panel.not_limited.added_integration_line"),
    },
    {
        name: translate("integrations.frontend.chat_panel.not_limited.keys"),
        line: translate("integrations.frontend.chat_panel.not_limited.keys_line"),
    },
];
</script>

<template>
    <DialogRoot :open="open" is-sheet-on-phone @close="$emit('close')">
        <Scrim @close="$emit('close')" />
        <DialogPanel
            size="md"
            :label="translate('integrations.frontend.chat_panel.not_limited.title')"
            header
            class="mx-4"
        >
            <template #header>
                <DialogHeader
                    :title="translate('integrations.frontend.chat_panel.not_limited.title')"
                    @close="$emit('close')"
                />
            </template>
            <DialogBody>
                <ul class="m-0 list-none divide-y divide-line px-5 py-0" data-not-limited-lines>
                    <template v-for="item in LINES" :key="item.name">
                        <li class="flex flex-wrap items-center gap-x-3 py-2 text-field">
                            <span class="flex-1 text-text">{{ item.name }}</span>
                            <span class="text-small text-text-3">{{ item.line }}</span>
                        </li>
                    </template>
                </ul>
            </DialogBody>
            <DialogFooter class="pt-5.5">
                <GhostButton :href="KEY_PAGE" target="_blank">
                    <Icon name="pop-out" :size="14" />
                    {{ translate("integrations.frontend.chat_panel.not_limited.key") }}
                </GhostButton>
                <SecondaryButton @click="$emit('close')">
                    {{ translate("integrations.frontend.chat_panel.not_limited.close") }}
                </SecondaryButton>
            </DialogFooter>
        </DialogPanel>
    </DialogRoot>
</template>
