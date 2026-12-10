import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Agents\Http\Pages\AgentsIndexPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentsIndexPage.php:38
* @route '/agents'
*/
const AgentsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentsIndexPage.url(options),
    method: 'get',
})

AgentsIndexPage.definition = {
    methods: ["get","head"],
    url: '/agents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Agents\Http\Pages\AgentsIndexPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentsIndexPage.php:38
* @route '/agents'
*/
AgentsIndexPage.url = (options?: RouteQueryOptions) => {
    return AgentsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Agents\Http\Pages\AgentsIndexPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentsIndexPage.php:38
* @route '/agents'
*/
AgentsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Agents\Http\Pages\AgentsIndexPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentsIndexPage.php:38
* @route '/agents'
*/
AgentsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AgentsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Agents\Http\Pages\AgentsIndexPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentsIndexPage.php:38
* @route '/agents'
*/
const AgentsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Agents\Http\Pages\AgentsIndexPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentsIndexPage.php:38
* @route '/agents'
*/
AgentsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Agents\Http\Pages\AgentsIndexPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentsIndexPage.php:38
* @route '/agents'
*/
AgentsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AgentsIndexPage.form = AgentsIndexPageForm

export default AgentsIndexPage