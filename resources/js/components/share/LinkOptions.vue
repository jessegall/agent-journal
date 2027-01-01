<script setup lang="ts">
import SwitchLine from "@components/form/SwitchLine.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";

/**
 * How long a public link opens and whether it asks for a password, which only a secure page can make.
 */

// ----------[ Setup ]----------

const lifetime = defineModel<string>("lifetime", { required: true });
const withPassword = defineModel<boolean>("withPassword", { required: true });

const CAN_SET_PASSWORD = window.isSecureContext;

const LIFETIMES = [
    { value: "1", label: translate("core.frontend.share.link.day") },
    { value: "7", label: translate("core.frontend.share.link.week") },
    { value: "30", label: translate("core.frontend.share.link.month") },
    { value: "90", label: translate("core.frontend.share.link.quarter") },
    { value: "0", label: translate("core.frontend.share.link.never") },
];
</script>

<template>
    <div class="flex flex-wrap items-center gap-2.5" data-link-lifetime>
        <span class="text-small text-text-3">{{ translate("core.frontend.share.link.lifetime") }}</span>
        <SegmentedControl
            v-model="lifetime"
            :label="translate('core.frontend.share.link.lifetime')"
            :items="LIFETIMES"
        />
    </div>
    <SwitchLine
        v-model="withPassword"
        :label="translate('core.frontend.share.link.password')"
        :disabled="!CAN_SET_PASSWORD"
        data-link-password
    />
    <template v-if="!CAN_SET_PASSWORD">
        <p class="m-0 text-small text-text-3" data-link-password-https>
            {{ translate("core.frontend.share.link.password_https") }}
        </p>
    </template>
</template>
