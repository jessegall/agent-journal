import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/v1'
*/
export const journal = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: journal.url(options),
    method: 'post',
})

journal.definition = {
    methods: ["post"],
    url: '/agent/mcp/v1',
} satisfies RouteDefinition<["post"]>

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/v1'
*/
journal.url = (options?: RouteQueryOptions) => {
    return journal.definition.url + queryParams(options)
}

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/v1'
*/
journal.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: journal.url(options),
    method: 'post',
})

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/v1'
*/
const journalForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: journal.url(options),
    method: 'post',
})

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/v1'
*/
journalForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: journal.url(options),
    method: 'post',
})

journal.form = journalForm

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/boost'
*/
export const boost = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: boost.url(options),
    method: 'post',
})

boost.definition = {
    methods: ["post"],
    url: '/agent/mcp/boost',
} satisfies RouteDefinition<["post"]>

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/boost'
*/
boost.url = (options?: RouteQueryOptions) => {
    return boost.definition.url + queryParams(options)
}

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/boost'
*/
boost.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: boost.url(options),
    method: 'post',
})

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/boost'
*/
const boostForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: boost.url(options),
    method: 'post',
})

/**
* @see vendor/laravel/mcp/src/Server/Registrar.php:52
* @route '/agent/mcp/boost'
*/
boostForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: boost.url(options),
    method: 'post',
})

boost.form = boostForm

const mcp = {
    journal: Object.assign(journal, journal),
    boost: Object.assign(boost, boost),
}

export default mcp