// The shared library a domain's setup page imports as @shared/setupRoutes: Core's routes that finish a setup, switch a
// settings group on or off and save a setting.
export { finish as finishSetup } from "@/routes/setups";
export { save as saveSettings, switchMethod as switchSettingsGroup } from "@/routes/settings";
