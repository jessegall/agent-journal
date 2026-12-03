import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
const SwitchSettingsGroupPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SwitchSettingsGroupPageController.url(options),
    method: 'post',
})

SwitchSettingsGroupPageController.definition = {
    methods: ["post"],
    url: '/settings/switch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
SwitchSettingsGroupPageController.url = (options?: RouteQueryOptions) => {
    return SwitchSettingsGroupPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
SwitchSettingsGroupPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SwitchSettingsGroupPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
const SwitchSettingsGroupPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SwitchSettingsGroupPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SwitchSettingsGroupPageController::__invoke
* @see app/Http/Controllers/SwitchSettingsGroupPageController.php:24
* @route '/settings/switch'
*/
SwitchSettingsGroupPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SwitchSettingsGroupPageController.url(options),
    method: 'post',
})

SwitchSettingsGroupPageController.form = SwitchSettingsGroupPageControllerForm

export default SwitchSettingsGroupPageController