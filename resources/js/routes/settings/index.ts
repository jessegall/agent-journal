import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
export const settings = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

settings.definition = {
    methods: ["get","head"],
    url: '/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
settings.url = (options?: RouteQueryOptions) => {
    return settings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
settings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
settings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
const settingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
settingsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:22
* @route '/settings'
*/
settingsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

settings.form = settingsForm

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
export const save = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/settings/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
save.url = (options?: RouteQueryOptions) => {
    return save.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
save.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
const saveForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
saveForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

save.form = saveForm

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
export const reset = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reset.url(options),
    method: 'post',
})

reset.definition = {
    methods: ["post"],
    url: '/settings/reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
reset.url = (options?: RouteQueryOptions) => {
    return reset.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
reset.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
const resetForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reset.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
resetForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reset.url(options),
    method: 'post',
})

reset.form = resetForm

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
export const switchMethod = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(options),
    method: 'post',
})

switchMethod.definition = {
    methods: ["post"],
    url: '/settings/switch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethod.url = (options?: RouteQueryOptions) => {
    return switchMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
const switchMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
switchMethodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(options),
    method: 'post',
})

switchMethod.form = switchMethodForm

const settingsNamespace = {
    settings: Object.assign(settings, settings),
    save: Object.assign(save, save),
    reset: Object.assign(reset, reset),
    switch: Object.assign(switchMethod, switchMethod),
}

export default settingsNamespace