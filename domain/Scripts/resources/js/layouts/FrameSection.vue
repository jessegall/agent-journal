<script setup lang="ts">
import { useScriptRedirects } from "../composables/useScriptRedirects";

/**
 * Scripts' part of the frame around every page: it moves the page to where a script's REDIRECT sends the user.
 */

// ----------[ Lifecycle ]----------

useScriptRedirects();
</script>

<template></template>
