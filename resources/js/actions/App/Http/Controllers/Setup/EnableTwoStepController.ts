import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see app/Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
const EnableTwoStepController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EnableTwoStepController.url(options),
    method: 'post',
})

EnableTwoStepController.definition = {
    methods: ["post"],
    url: '/setup/security',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see app/Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
EnableTwoStepController.url = (options?: RouteQueryOptions) => {
    return EnableTwoStepController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see app/Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
EnableTwoStepController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EnableTwoStepController.url(options),
    method: 'post',
})

export default EnableTwoStepController