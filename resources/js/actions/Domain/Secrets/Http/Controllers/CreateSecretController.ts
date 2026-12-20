import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Secrets\Http\Controllers\CreateSecretController::__invoke
* @route '/secrets'
*/
const CreateSecretController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateSecretController.url(options),
    method: 'post',
})

CreateSecretController.definition = {
    methods: ["post"],
    url: '/secrets',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Secrets\Http\Controllers\CreateSecretController::__invoke
* @route '/secrets'
*/
CreateSecretController.url = (options?: RouteQueryOptions) => {
    return CreateSecretController.definition.url + queryParams(options)
}

/**
* @see \Domain\Secrets\Http\Controllers\CreateSecretController::__invoke
* @route '/secrets'
*/
CreateSecretController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateSecretController.url(options),
    method: 'post',
})

export default CreateSecretController