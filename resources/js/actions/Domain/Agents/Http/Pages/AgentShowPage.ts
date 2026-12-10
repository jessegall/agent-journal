import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Agents\Http\Pages\AgentShowPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentShowPage.php:38
* @route '/agents/{agent}'
*/
const AgentShowPage = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentShowPage.url(args, options),
    method: 'get',
})

AgentShowPage.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Agents\Http\Pages\AgentShowPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentShowPage.php:38
* @route '/agents/{agent}'
*/
AgentShowPage.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { agent: args }
    }

    if (Array.isArray(args)) {
        args = {
            agent: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
    }

    return AgentShowPage.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Agents\Http\Pages\AgentShowPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentShowPage.php:38
* @route '/agents/{agent}'
*/
AgentShowPage.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Agents\Http\Pages\AgentShowPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentShowPage.php:38
* @route '/agents/{agent}'
*/
AgentShowPage.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AgentShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Agents\Http\Pages\AgentShowPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentShowPage.php:38
* @route '/agents/{agent}'
*/
const AgentShowPageForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Agents\Http\Pages\AgentShowPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentShowPage.php:38
* @route '/agents/{agent}'
*/
AgentShowPageForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Agents\Http\Pages\AgentShowPage::__invoke
* @see domain/Agents/src/Http/Pages/AgentShowPage.php:38
* @route '/agents/{agent}'
*/
AgentShowPageForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AgentShowPage.form = AgentShowPageForm

export default AgentShowPage