import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Users\AddUserController::__invoke
* @route '/settings/users'
*/
const AddUserController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddUserController.url(options),
    method: 'post',
})

AddUserController.definition = {
    methods: ["post"],
    url: '/settings/users',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Users\AddUserController::__invoke
* @route '/settings/users'
*/
AddUserController.url = (options?: RouteQueryOptions) => {
    return AddUserController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Users\AddUserController::__invoke
* @route '/settings/users'
*/
AddUserController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddUserController.url(options),
    method: 'post',
})

export default AddUserController