import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
const SettingsController4b87d2df7e3aa853f6720faea796e36c = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

SettingsController4b87d2df7e3aa853f6720faea796e36c.definition = {
    methods: ["get","head"],
    url: '/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36c.url = (options?: RouteQueryOptions) => {
    return SettingsController4b87d2df7e3aa853f6720faea796e36c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
const SettingsController4b87d2df7e3aa853f6720faea796e36cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36cForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4b87d2df7e3aa853f6720faea796e36c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsController4b87d2df7e3aa853f6720faea796e36c.form = SettingsController4b87d2df7e3aa853f6720faea796e36cForm
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
const SettingsController4ec945e2988981c9d2e53fda970196ef = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'get',
})

SettingsController4ec945e2988981c9d2e53fda970196ef.definition = {
    methods: ["get","head"],
    url: '/settings/services/{group}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
SettingsController4ec945e2988981c9d2e53fda970196ef.url = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { group: args }
    }

    if (Array.isArray(args)) {
        args = {
            group: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        group: args.group,
    }

    return SettingsController4ec945e2988981c9d2e53fda970196ef.definition.url
            .replace('{group}', parsedArgs.group.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
SettingsController4ec945e2988981c9d2e53fda970196ef.get = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
SettingsController4ec945e2988981c9d2e53fda970196ef.head = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
const SettingsController4ec945e2988981c9d2e53fda970196efForm = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
SettingsController4ec945e2988981c9d2e53fda970196efForm.get = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}'
*/
SettingsController4ec945e2988981c9d2e53fda970196efForm.head = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsController4ec945e2988981c9d2e53fda970196ef.form = SettingsController4ec945e2988981c9d2e53fda970196efForm
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
const SettingsController783a20f520d2339cdec36f8291eb8ee1 = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'get',
})

SettingsController783a20f520d2339cdec36f8291eb8ee1.definition = {
    methods: ["get","head"],
    url: '/settings/services/{group}/{service}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
SettingsController783a20f520d2339cdec36f8291eb8ee1.url = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            group: args[0],
            service: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        group: args.group,
        service: args.service,
    }

    return SettingsController783a20f520d2339cdec36f8291eb8ee1.definition.url
            .replace('{group}', parsedArgs.group.toString())
            .replace('{service}', parsedArgs.service.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
SettingsController783a20f520d2339cdec36f8291eb8ee1.get = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
SettingsController783a20f520d2339cdec36f8291eb8ee1.head = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
const SettingsController783a20f520d2339cdec36f8291eb8ee1Form = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
SettingsController783a20f520d2339cdec36f8291eb8ee1Form.get = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/services/{group}/{service}'
*/
SettingsController783a20f520d2339cdec36f8291eb8ee1Form.head = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsController783a20f520d2339cdec36f8291eb8ee1.form = SettingsController783a20f520d2339cdec36f8291eb8ee1Form
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
const SettingsControlleradcde40f2504371d9e6bed41464c641e = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsControlleradcde40f2504371d9e6bed41464c641e.url(args, options),
    method: 'get',
})

SettingsControlleradcde40f2504371d9e6bed41464c641e.definition = {
    methods: ["get","head"],
    url: '/settings/{section}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
SettingsControlleradcde40f2504371d9e6bed41464c641e.url = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { section: args }
    }

    if (Array.isArray(args)) {
        args = {
            section: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        section: args.section,
    }

    return SettingsControlleradcde40f2504371d9e6bed41464c641e.definition.url
            .replace('{section}', parsedArgs.section.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
SettingsControlleradcde40f2504371d9e6bed41464c641e.get = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsControlleradcde40f2504371d9e6bed41464c641e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
SettingsControlleradcde40f2504371d9e6bed41464c641e.head = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsControlleradcde40f2504371d9e6bed41464c641e.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
const SettingsControlleradcde40f2504371d9e6bed41464c641eForm = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsControlleradcde40f2504371d9e6bed41464c641e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
SettingsControlleradcde40f2504371d9e6bed41464c641eForm.get = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsControlleradcde40f2504371d9e6bed41464c641e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see Http/Controllers/SettingsController.php:16
* @route '/settings/{section}'
*/
SettingsControlleradcde40f2504371d9e6bed41464c641eForm.head = (args: { section: string | number } | [section: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsControlleradcde40f2504371d9e6bed41464c641e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsControlleradcde40f2504371d9e6bed41464c641e.form = SettingsControlleradcde40f2504371d9e6bed41464c641eForm

/**
* Multiple routes resolve to \App\Http\Controllers\SettingsController::SettingsController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `SettingsController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const SettingsController = {
    '/settings': SettingsController4b87d2df7e3aa853f6720faea796e36c,
    '/settings/services/{group}': SettingsController4ec945e2988981c9d2e53fda970196ef,
    '/settings/services/{group}/{service}': SettingsController783a20f520d2339cdec36f8291eb8ee1,
    '/settings/{section}': SettingsControlleradcde40f2504371d9e6bed41464c641e,
}

export default SettingsController