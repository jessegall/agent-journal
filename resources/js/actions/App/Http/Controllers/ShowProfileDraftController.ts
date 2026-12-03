import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
const ShowProfileDraftController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowProfileDraftController.url(options),
    method: 'post',
})

ShowProfileDraftController.definition = {
    methods: ["post"],
    url: '/profiles/draft/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
ShowProfileDraftController.url = (options?: RouteQueryOptions) => {
    return ShowProfileDraftController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
ShowProfileDraftController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowProfileDraftController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
const ShowProfileDraftControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShowProfileDraftController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ShowProfileDraftController::__invoke
* @see app/Http/Controllers/ShowProfileDraftController.php:16
* @route '/profiles/draft/show'
*/
ShowProfileDraftControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShowProfileDraftController.url(options),
    method: 'post',
})

ShowProfileDraftController.form = ShowProfileDraftControllerForm

export default ShowProfileDraftController