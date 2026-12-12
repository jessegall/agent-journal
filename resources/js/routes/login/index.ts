import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import code414516 from './code'
/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
export const code = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: code.url(options),
    method: 'get',
})

code.definition = {
    methods: ["get","head"],
    url: '/login/code',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
code.url = (options?: RouteQueryOptions) => {
    return code.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
code.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: code.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
code.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: code.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
const codeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: code.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
codeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: code.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
codeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: code.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

code.form = codeForm

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
export const backupCode = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: backupCode.url(options),
    method: 'get',
})

backupCode.definition = {
    methods: ["get","head"],
    url: '/login/backup-code',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
backupCode.url = (options?: RouteQueryOptions) => {
    return backupCode.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
backupCode.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: backupCode.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
backupCode.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: backupCode.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
const backupCodeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: backupCode.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
backupCodeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: backupCode.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
backupCodeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: backupCode.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

backupCode.form = backupCodeForm

const login = {
    code: Object.assign(code, code414516),
    backupCode: Object.assign(backupCode, backupCode),
}

export default login