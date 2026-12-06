import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
const SaveSettingsPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSettingsPageController.url(options),
    method: 'post',
})

SaveSettingsPageController.definition = {
    methods: ["post"],
    url: '/settings/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
SaveSettingsPageController.url = (options?: RouteQueryOptions) => {
    return SaveSettingsPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
SaveSettingsPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSettingsPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
const SaveSettingsPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveSettingsPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveSettingsPageController::__invoke
* @see app/Http/Controllers/SaveSettingsPageController.php:23
* @route '/settings/save'
*/
SaveSettingsPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveSettingsPageController.url(options),
    method: 'post',
})

SaveSettingsPageController.form = SaveSettingsPageControllerForm

export default SaveSettingsPageController