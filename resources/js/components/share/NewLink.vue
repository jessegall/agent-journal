<script setup lang="ts">
import { translate } from "@shared/translate";
import CopyField from "./CopyField.vue";

/**
 * A link that was just made, with its password: the one time they can be copied or selected.
 */

// ----------[ Setup ]----------

defineProps<{
    link: string;
    password: string | null;
}>();
</script>

<template>
    <div class="flex flex-col gap-1.5" data-new-link>
        <p class="m-0 text-small text-text-3">
            {{
                password
                    ? translate("core.frontend.share.link.once_with_password")
                    : translate("core.frontend.share.link.once")
            }}
        </p>
        <CopyField
            :value="link"
            :label="translate('core.frontend.share.link.label')"
            :copy-label="translate('core.frontend.share.link.copy')"
            data-new-link-field
        />
        <template v-if="password">
            <CopyField
                :value="password"
                :label="translate('core.frontend.share.link.password')"
                :copy-label="translate('core.frontend.share.link.copy_password')"
                data-new-password-field
            />
        </template>
    </div>
</template>
