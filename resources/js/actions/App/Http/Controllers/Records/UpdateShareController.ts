import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\UpdateShareController::__invoke
* @route '/share/update'
*/
const UpdateShareController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateShareController.url(options),
    method: 'post',
})

UpdateShareController.definition = {
    methods: ["post"],
    url: '/share/update',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\UpdateShareController::__invoke
* @route '/share/update'
*/
UpdateShareController.url = (options?: RouteQueryOptions) => {
    return UpdateShareController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\UpdateShareController::__invoke
* @route '/share/update'
*/
UpdateShareController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateShareController.url(options),
    method: 'post',
})

export default UpdateShareController