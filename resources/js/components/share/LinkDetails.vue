<script setup lang="ts">
import { dateTimeWithOffset } from "@shared/format";
import { translate } from "@shared/translate";
import type { SharedLinkShown } from "@shared/useEndLink";

/** Shows the version, address, end and owner of a shared link. */

// ----------[ Setup ]----------

defineProps<{
    link: SharedLinkShown;
}>();
</script>

<template>
    <template v-if="link.version">
        <p class="m-0 text-text">
            {{ translate("core.frontend.share.link.version", { version: link.version }) }}
        </p>
    </template>
    <p class="m-0 wrap-anywhere text-text-2" data-link-origin>{{ link.origin }}</p>
    <p class="m-0 text-text-2" data-link-ends>
        {{
            link.endsAt
                ? translate("core.frontend.share.link.ends", { date: dateTimeWithOffset(link.endsAt) })
                : translate("core.frontend.share.link.never_ends")
        }}
    </p>
    <template v-if="link.sharedBy">
        <p class="m-0 text-text-2" data-link-shared-by>
            {{ translate("core.frontend.share.link.shared_by", { name: link.sharedBy }) }}
        </p>
    </template>
    <template v-if="link.asksPassword">
        <p class="m-0 text-text-2" data-link-asks-password>
            {{ translate("core.frontend.share.link.asks_password") }}
        </p>
    </template>
    <template v-if="link.isTemporary">
        <p class="m-0 text-text-2" data-link-temporary>{{ translate("core.frontend.share.link.temporary") }}</p>
    </template>
    <template v-if="link.isPaused">
        <p class="m-0 text-tone-warn" data-link-paused>{{ translate("core.frontend.share.link.paused") }}</p>
    </template>
</template>
