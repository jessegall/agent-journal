import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
const ResetSettingsPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ResetSettingsPageController.url(options),
    method: 'post',
})

ResetSettingsPageController.definition = {
    methods: ["post"],
    url: '/settings/reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
ResetSettingsPageController.url = (options?: RouteQueryOptions) => {
    return ResetSettingsPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
ResetSettingsPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ResetSettingsPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
const ResetSettingsPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ResetSettingsPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ResetSettingsPageController::__invoke
* @see app/Http/Controllers/ResetSettingsPageController.php:23
* @route '/settings/reset'
*/
ResetSettingsPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ResetSettingsPageController.url(options),
    method: 'post',
})

ResetSettingsPageController.form = ResetSettingsPageControllerForm

export default ResetSettingsPageController