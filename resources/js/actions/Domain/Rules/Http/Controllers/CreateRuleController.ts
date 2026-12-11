import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\CreateRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/CreateRuleController.php:35
* @route '/rules'
*/
const CreateRuleController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateRuleController.url(options),
    method: 'post',
})

CreateRuleController.definition = {
    methods: ["post"],
    url: '/rules',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Rules\Http\Controllers\CreateRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/CreateRuleController.php:35
* @route '/rules'
*/
CreateRuleController.url = (options?: RouteQueryOptions) => {
    return CreateRuleController.definition.url + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\CreateRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/CreateRuleController.php:35
* @route '/rules'
*/
CreateRuleController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateRuleController.url(options),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\CreateRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/CreateRuleController.php:35
* @route '/rules'
*/
const CreateRuleControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateRuleController.url(options),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\CreateRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/CreateRuleController.php:35
* @route '/rules'
*/
CreateRuleControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateRuleController.url(options),
    method: 'post',
})

CreateRuleController.form = CreateRuleControllerForm

export default CreateRuleController