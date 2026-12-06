import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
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
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36c.url = (options?: RouteQueryOptions) => {
    return SettingsController4b87d2df7e3aa853f6720faea796e36c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
const SettingsController4b87d2df7e3aa853f6720faea796e36cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings'
*/
SettingsController4b87d2df7e3aa853f6720faea796e36cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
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
* @see app/Http/Controllers/SettingsController.php:15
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
* @see app/Http/Controllers/SettingsController.php:15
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
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
SettingsController4ec945e2988981c9d2e53fda970196ef.get = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
SettingsController4ec945e2988981c9d2e53fda970196ef.head = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
const SettingsController4ec945e2988981c9d2e53fda970196efForm = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}'
*/
SettingsController4ec945e2988981c9d2e53fda970196efForm.get = (args: { group: string | number } | [group: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController4ec945e2988981c9d2e53fda970196ef.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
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
* @see app/Http/Controllers/SettingsController.php:15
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
* @see app/Http/Controllers/SettingsController.php:15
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
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
SettingsController783a20f520d2339cdec36f8291eb8ee1.get = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
SettingsController783a20f520d2339cdec36f8291eb8ee1.head = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
const SettingsController783a20f520d2339cdec36f8291eb8ee1Form = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services/{group}/{service}'
*/
SettingsController783a20f520d2339cdec36f8291eb8ee1Form.get = (args: { group: string | number, service: string | number } | [group: string | number, service: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController783a20f520d2339cdec36f8291eb8ee1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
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
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
const SettingsController576b9eb552441ad33548067b8fe839f1 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController576b9eb552441ad33548067b8fe839f1.url(options),
    method: 'get',
})

SettingsController576b9eb552441ad33548067b8fe839f1.definition = {
    methods: ["get","head"],
    url: '/settings/services',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
SettingsController576b9eb552441ad33548067b8fe839f1.url = (options?: RouteQueryOptions) => {
    return SettingsController576b9eb552441ad33548067b8fe839f1.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
SettingsController576b9eb552441ad33548067b8fe839f1.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController576b9eb552441ad33548067b8fe839f1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
SettingsController576b9eb552441ad33548067b8fe839f1.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController576b9eb552441ad33548067b8fe839f1.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
const SettingsController576b9eb552441ad33548067b8fe839f1Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController576b9eb552441ad33548067b8fe839f1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
SettingsController576b9eb552441ad33548067b8fe839f1Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController576b9eb552441ad33548067b8fe839f1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/services'
*/
SettingsController576b9eb552441ad33548067b8fe839f1Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController576b9eb552441ad33548067b8fe839f1.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsController576b9eb552441ad33548067b8fe839f1.form = SettingsController576b9eb552441ad33548067b8fe839f1Form
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
const SettingsController0b380b80ad0d3f1c79b61e65696d86b1 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController0b380b80ad0d3f1c79b61e65696d86b1.url(options),
    method: 'get',
})

SettingsController0b380b80ad0d3f1c79b61e65696d86b1.definition = {
    methods: ["get","head"],
    url: '/settings/request-log',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
SettingsController0b380b80ad0d3f1c79b61e65696d86b1.url = (options?: RouteQueryOptions) => {
    return SettingsController0b380b80ad0d3f1c79b61e65696d86b1.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
SettingsController0b380b80ad0d3f1c79b61e65696d86b1.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController0b380b80ad0d3f1c79b61e65696d86b1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
SettingsController0b380b80ad0d3f1c79b61e65696d86b1.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController0b380b80ad0d3f1c79b61e65696d86b1.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
const SettingsController0b380b80ad0d3f1c79b61e65696d86b1Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController0b380b80ad0d3f1c79b61e65696d86b1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
SettingsController0b380b80ad0d3f1c79b61e65696d86b1Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController0b380b80ad0d3f1c79b61e65696d86b1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/request-log'
*/
SettingsController0b380b80ad0d3f1c79b61e65696d86b1Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController0b380b80ad0d3f1c79b61e65696d86b1.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsController0b380b80ad0d3f1c79b61e65696d86b1.form = SettingsController0b380b80ad0d3f1c79b61e65696d86b1Form
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
const SettingsController9a128578f6fbfe36bdcc725ad90f9e9a = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.url(options),
    method: 'get',
})

SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.definition = {
    methods: ["get","head"],
    url: '/settings/system',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.url = (options?: RouteQueryOptions) => {
    return SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
const SettingsController9a128578f6fbfe36bdcc725ad90f9e9aForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
SettingsController9a128578f6fbfe36bdcc725ad90f9e9aForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/system'
*/
SettingsController9a128578f6fbfe36bdcc725ad90f9e9aForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsController9a128578f6fbfe36bdcc725ad90f9e9a.form = SettingsController9a128578f6fbfe36bdcc725ad90f9e9aForm
/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
const SettingsControllerdf185d80dba8ee7422d9a286668b1188 = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsControllerdf185d80dba8ee7422d9a286668b1188.url(args, options),
    method: 'get',
})

SettingsControllerdf185d80dba8ee7422d9a286668b1188.definition = {
    methods: ["get","head"],
    url: '/settings/{settingGroup}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
SettingsControllerdf185d80dba8ee7422d9a286668b1188.url = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { settingGroup: args }
    }

    if (Array.isArray(args)) {
        args = {
            settingGroup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        settingGroup: args.settingGroup,
    }

    return SettingsControllerdf185d80dba8ee7422d9a286668b1188.definition.url
            .replace('{settingGroup}', parsedArgs.settingGroup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
SettingsControllerdf185d80dba8ee7422d9a286668b1188.get = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SettingsControllerdf185d80dba8ee7422d9a286668b1188.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
SettingsControllerdf185d80dba8ee7422d9a286668b1188.head = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SettingsControllerdf185d80dba8ee7422d9a286668b1188.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
const SettingsControllerdf185d80dba8ee7422d9a286668b1188Form = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsControllerdf185d80dba8ee7422d9a286668b1188.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
SettingsControllerdf185d80dba8ee7422d9a286668b1188Form.get = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsControllerdf185d80dba8ee7422d9a286668b1188.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SettingsController::__invoke
* @see app/Http/Controllers/SettingsController.php:15
* @route '/settings/{settingGroup}'
*/
SettingsControllerdf185d80dba8ee7422d9a286668b1188Form.head = (args: { settingGroup: string | number } | [settingGroup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SettingsControllerdf185d80dba8ee7422d9a286668b1188.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SettingsControllerdf185d80dba8ee7422d9a286668b1188.form = SettingsControllerdf185d80dba8ee7422d9a286668b1188Form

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
    '/settings/services': SettingsController576b9eb552441ad33548067b8fe839f1,
    '/settings/request-log': SettingsController0b380b80ad0d3f1c79b61e65696d86b1,
    '/settings/system': SettingsController9a128578f6fbfe36bdcc725ad90f9e9a,
    '/settings/{settingGroup}': SettingsControllerdf185d80dba8ee7422d9a286668b1188,
}

export default SettingsController