import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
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
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
ShowProfileDraftController.url = (options?: RouteQueryOptions) => {
    return ShowProfileDraftController.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
ShowProfileDraftController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowProfileDraftController.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
const ShowProfileDraftControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShowProfileDraftController.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
ShowProfileDraftControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShowProfileDraftController.url(options),
    method: 'post',
})

ShowProfileDraftController.form = ShowProfileDraftControllerForm

export default ShowProfileDraftController