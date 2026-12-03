import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
const SaveProfileDraftController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveProfileDraftController.url(options),
    method: 'post',
})

SaveProfileDraftController.definition = {
    methods: ["post"],
    url: '/profiles/draft/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
SaveProfileDraftController.url = (options?: RouteQueryOptions) => {
    return SaveProfileDraftController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
SaveProfileDraftController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveProfileDraftController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
const SaveProfileDraftControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveProfileDraftController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveProfileDraftController::__invoke
* @see app/Http/Controllers/SaveProfileDraftController.php:20
* @route '/profiles/draft/save'
*/
SaveProfileDraftControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveProfileDraftController.url(options),
    method: 'post',
})

SaveProfileDraftController.form = SaveProfileDraftControllerForm

export default SaveProfileDraftController