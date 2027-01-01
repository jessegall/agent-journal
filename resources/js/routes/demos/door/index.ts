import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\OpenDemoDoorController::__invoke
* @route '/demo-door/open'
*/
export const open = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: open.url(options),
    method: 'post',
})

open.definition = {
    methods: ["post"],
    url: '/demo-door/open',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\OpenDemoDoorController::__invoke
* @route '/demo-door/open'
*/
open.url = (options?: RouteQueryOptions) => {
    return open.definition.url + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\OpenDemoDoorController::__invoke
* @route '/demo-door/open'
*/
open.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: open.url(options),
    method: 'post',
})

/**
* @see \Domain\Demos\Http\Controllers\CheckDemoDoorController::__invoke
* @route '/demo-door/check'
*/
export const check = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: check.url(options),
    method: 'post',
})

check.definition = {
    methods: ["post"],
    url: '/demo-door/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\CheckDemoDoorController::__invoke
* @route '/demo-door/check'
*/
check.url = (options?: RouteQueryOptions) => {
    return check.definition.url + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\CheckDemoDoorController::__invoke
* @route '/demo-door/check'
*/
check.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: check.url(options),
    method: 'post',
})

/**
* @see \Domain\Demos\Http\Controllers\UseDemoDoorController::__invoke
* @route '/demo-door/used'
*/
export const used = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: used.url(options),
    method: 'post',
})

used.definition = {
    methods: ["post"],
    url: '/demo-door/used',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\UseDemoDoorController::__invoke
* @route '/demo-door/used'
*/
used.url = (options?: RouteQueryOptions) => {
    return used.definition.url + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\UseDemoDoorController::__invoke
* @route '/demo-door/used'
*/
used.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: used.url(options),
    method: 'post',
})

const door = {
    open: Object.assign(open, open),
    check: Object.assign(check, check),
    used: Object.assign(used, used),
}

export default door