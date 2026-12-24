<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SwitchMark from "@components/form/SwitchMark.vue";
import Icon from "@components/icon/Icon.vue";
import { translate, type TextKey } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import type { ChatIntegrationData, ChatIntegrationsData } from "@generated/types/integrations";

type PanelText = TextKey extends infer Key
    ? Key extends `integrations.frontend.chat_panel.${infer Name}`
        ? Name
        : never
    : never;

/**
 * The integrations of the chat's owner, which its agents may use: the owner flips "Allow all" on one to let the agents
 * do everything with it without asking, or "Use here" on the GitHub account they work with; anyone else sees the same
 * list read only.
 */

// ----------[ Setup ]----------

defineProps<{
    integrations?: ChatIntegrationsData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const opened = ref<string | null>(null);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function flip(item: ChatIntegrationData): void {
    if (item.switch === null || item.switch.disabledReason !== null) return;

    choose(item.switch);
}

function toggle(item: ChatIntegrationData): void {
    opened.value = opened.value === item.key ? null : item.key;
}

function t(key: PanelText, replace: Record<string, string | number> = {}): string {
    return translate(`integrations.frontend.chat_panel.${key}`, replace);
}
</script>

<template>
    <template v-if="integrations">
        <template v-if="integrations.ownerName !== ''">
            <div class="flex min-h-9 items-center gap-2 px-4 text-small text-text-3" data-chat-integrations-owner>
                <span class="min-w-0 flex-1 truncate">
                    {{ t("owner") }} ·
                    <span class="font-medium text-text">{{ integrations.ownerName }}</span>
                </span>
                <span class="flex-none rounded-full bg-bg-2 px-2 py-0.5 text-meta">
                    {{ integrations.isOwner ? t("you") : t("read_only") }}
                </span>
            </div>
        </template>
        <template v-if="integrations.items.length === 0">
            <EmptyState density="panel" icon="connections" :title="t('empty.title')" :text="t('empty.text')" />
            <div class="flex justify-center pb-4">
                <Link
                    :href="integrations.manageHref"
                    class="text-small text-brand-text hover:underline"
                    data-chat-integrations-manage
                >
                    {{ t("empty.action") }}
                </Link>
            </div>
        </template>
        <template v-else>
            <ul data-chat-integrations>
                <template v-for="item in integrations.items" :key="item.key">
                    <li :data-chat-integration="item.key">
                        <div class="flex min-h-12 items-center gap-3 px-4 hover:bg-hover pointer-coarse:min-h-14">
                            <BaseButton
                                class="flex min-w-0 flex-1 items-center gap-3 text-left outline-none focus-visible:outline-2 focus-visible:outline-focus"
                                :aria-expanded="opened === item.key"
                                @click="toggle(item)"
                            >
                                <span
                                    class="grid size-8 flex-none place-items-center rounded-control bg-bg-2 text-text-2"
                                >
                                    <Icon name="connections" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex min-w-0 items-center gap-1.5">
                                        <span class="truncate text-field font-medium text-text">{{ item.name }}</span>
                                        <template v-if="item.isBuiltIn">
                                            <span class="flex-none rounded-full bg-bg-2 px-1.5 text-meta text-text-3">
                                                {{ t("built_in") }}
                                            </span>
                                        </template>
                                    </span>
                                    <span
                                        class="block truncate text-meta"
                                        :class="item.needsSignIn ? 'text-tone-warn' : 'text-text-3'"
                                        data-chat-integration-state
                                    >
                                        {{ item.state }}
                                    </span>
                                </span>
                            </BaseButton>
                            <template v-if="item.switch">
                                <BaseButton
                                    class="flex flex-none items-center gap-2 rounded-control px-1 py-2 text-meta text-text-3 outline-none focus-visible:outline-2 focus-visible:outline-focus disabled:opacity-60 pointer-coarse:min-h-11"
                                    role="switch"
                                    :aria-checked="item.isOn"
                                    :aria-label="item.switch.label"
                                    :disabled="item.switch.disabledReason !== null"
                                    :title="item.switch.disabledReason ?? undefined"
                                    data-chat-integration-switch
                                    @click="flip(item)"
                                >
                                    <template v-if="item.switch.disabledReason">
                                        <span>{{ item.switch.disabledReason }}</span>
                                    </template>
                                    <template v-else>
                                        <span>{{ item.switch.label }}</span>
                                    </template>
                                    <SwitchMark :checked="item.isOn" />
                                </BaseButton>
                            </template>
                        </div>
                        <template v-if="opened === item.key">
                            <dl
                                class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 px-4 pb-3 pl-15 text-small"
                                data-chat-integration-details
                            >
                                <template v-if="item.isBuiltIn">
                                    <dt class="text-text-3">{{ t("github_work") }}</dt>
                                    <dd class="text-text-2">{{ item.isOn ? t("allowed") : t("off") }}</dd>
                                </template>
                                <template v-else>
                                    <dt class="text-text-3">{{ t("reads", { count: item.reads }) }}</dt>
                                    <dd class="text-text-2">{{ t("at_once") }}</dd>
                                    <dt class="text-text-3">{{ t("changes", { count: item.changes }) }}</dt>
                                    <dd class="text-text-2">{{ item.isOn ? t("allowed") : t("ask_owner") }}</dd>
                                </template>
                            </dl>
                            <template v-if="item.needsSignIn && integrations.isOwner">
                                <div class="px-4 pb-3 pl-15">
                                    <Link :href="item.href" class="text-small text-brand-text hover:underline">
                                        {{ t("sign_in") }}
                                    </Link>
                                </div>
                            </template>
                        </template>
                    </li>
                </template>
            </ul>
            <template v-if="integrations.isOwner">
                <div class="px-4 py-3">
                    <Link
                        :href="integrations.manageHref"
                        class="text-small text-brand-text hover:underline"
                        data-chat-integrations-manage
                    >
                        {{ t("manage") }}
                    </Link>
                </div>
            </template>
        </template>
    </template>
</template>
