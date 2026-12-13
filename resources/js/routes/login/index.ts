import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
import code414516 from './code'
/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:28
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
* @see app/Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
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
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
code.url = (options?: RouteQueryOptions) => {
    return code.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
code.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: code.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
code.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: code.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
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
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
backupCode.url = (options?: RouteQueryOptions) => {
    return backupCode.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
backupCode.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: backupCode.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
backupCode.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: backupCode.url(options),
    method: 'head',
})

const login = {
    code: Object.assign(code, code414516),
    backupCode: Object.assign(backupCode, backupCode),
}

export default login