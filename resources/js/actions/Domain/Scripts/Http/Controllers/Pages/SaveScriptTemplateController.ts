import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:20
* @route '/scripts/templates'
*/
const SaveScriptTemplateController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveScriptTemplateController.url(options),
    method: 'post',
})

SaveScriptTemplateController.definition = {
    methods: ["post"],
    url: '/scripts/templates',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:20
* @route '/scripts/templates'
*/
SaveScriptTemplateController.url = (options?: RouteQueryOptions) => {
    return SaveScriptTemplateController.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:20
* @route '/scripts/templates'
*/
SaveScriptTemplateController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveScriptTemplateController.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:20
* @route '/scripts/templates'
*/
const SaveScriptTemplateControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveScriptTemplateController.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:20
* @route '/scripts/templates'
*/
SaveScriptTemplateControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveScriptTemplateController.url(options),
    method: 'post',
})

SaveScriptTemplateController.form = SaveScriptTemplateControllerForm

export default SaveScriptTemplateController