import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileRunController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/profiles/runs/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileRunController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileRunController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileRunController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: show.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ShowProfileRunController::__invoke
* @see domain/Profiles/src/Http/Controllers/ShowProfileRunController.php:16
* @route '/profiles/runs/show'
*/
showForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: show.url(options),
    method: 'post',
})

show.form = showForm

const runs = {
    show: Object.assign(show, show),
}

export default runs