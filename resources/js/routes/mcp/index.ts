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

const mcp = {
    journal: Object.assign(journal, journal),
}

export default mcp