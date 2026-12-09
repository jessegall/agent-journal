import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/profiles/draft/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: show.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileDraftController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileDraftController.php:19
* @route '/profiles/draft/show'
*/
showForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: show.url(options),
    method: 'post',
})

show.form = showForm

const draft = {
    show: Object.assign(show, show),
}

export default draft