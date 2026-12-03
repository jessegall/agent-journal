import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills'
*/
const SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'get',
})

SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.definition = {
    methods: ["get","head"],
    url: '/skills',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills'
*/
SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.url = (options?: RouteQueryOptions) => {
    return SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills'
*/
SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills'
*/
SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills'
*/
const SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills'
*/
SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills'
*/
SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146.form = SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146Form
/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills/{skill}'
*/
const SkillsControllerbc852ec7cdfd511d7803b46eb2795db1 = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'get',
})

SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.definition = {
    methods: ["get","head"],
    url: '/skills/{skill}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills/{skill}'
*/
SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { skill: args }
    }

    if (Array.isArray(args)) {
        args = {
            skill: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        skill: args.skill,
    }

    return SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills/{skill}'
*/
SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills/{skill}'
*/
SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills/{skill}'
*/
const SkillsControllerbc852ec7cdfd511d7803b46eb2795db1Form = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills/{skill}'
*/
SkillsControllerbc852ec7cdfd511d7803b46eb2795db1Form.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::__invoke
* @see app/Http/Controllers/Skills/SkillsController.php:20
* @route '/skills/{skill}'
*/
SkillsControllerbc852ec7cdfd511d7803b46eb2795db1Form.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SkillsControllerbc852ec7cdfd511d7803b46eb2795db1.form = SkillsControllerbc852ec7cdfd511d7803b46eb2795db1Form

/**
* Multiple routes resolve to \App\Http\Controllers\Skills\SkillsController::SkillsController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `SkillsController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const SkillsController = {
    '/skills': SkillsController959dc9a14e4c2e5eec51ea9e4fbd8146,
    '/skills/{skill}': SkillsControllerbc852ec7cdfd511d7803b46eb2795db1,
}

export default SkillsController