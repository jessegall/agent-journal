import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Passwords\ConfirmPasswordController::__invoke
* @route '/confirm-password'
*/
const ConfirmPasswordController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmPasswordController.url(options),
    method: 'post',
})

ConfirmPasswordController.definition = {
    methods: ["post"],
    url: '/confirm-password',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Passwords\ConfirmPasswordController::__invoke
* @route '/confirm-password'
*/
ConfirmPasswordController.url = (options?: RouteQueryOptions) => {
    return ConfirmPasswordController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Passwords\ConfirmPasswordController::__invoke
* @route '/confirm-password'
*/
ConfirmPasswordController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmPasswordController.url(options),
    method: 'post',
})

export default ConfirmPasswordController