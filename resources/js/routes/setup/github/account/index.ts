import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/github/account',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm
