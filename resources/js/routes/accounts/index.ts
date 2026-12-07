import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\AccountsController::accounts
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
export const accounts = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: accounts.url(options),
    method: 'get',
})

accounts.definition = {
    methods: ["get","head"],
    url: '/accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::accounts
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
accounts.url = (options?: RouteQueryOptions) => {
    return accounts.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::accounts
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
accounts.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: accounts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::accounts
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
accounts.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: accounts.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::accounts
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
const accountsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: accounts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::accounts
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
accountsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: accounts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::accounts
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
accountsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: accounts.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

accounts.form = accountsForm

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
export const newMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

newMethod.definition = {
    methods: ["get","head"],
    url: '/accounts/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethod.url = (options?: RouteQueryOptions) => {
    return newMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
const newMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

newMethod.form = newMethodForm

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
export const renewal = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: renewal.url(args, options),
    method: 'get',
})

renewal.definition = {
    methods: ["get","head"],
    url: '/accounts/{account}/sign-in-again',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewal.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { account: args }
    }

    if (Array.isArray(args)) {
        args = {
            account: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        account: args.account,
    }

    return renewal.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewal.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: renewal.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewal.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: renewal.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
const renewalForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: renewal.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewalForm.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: renewal.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewalForm.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: renewal.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

renewal.form = renewalForm

/**
* @see \App\Http\Controllers\Skills\SkillsController::skills
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
export const skills = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: skills.url(options),
    method: 'get',
})

skills.definition = {
    methods: ["get","head"],
    url: '/skills',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Skills\SkillsController::skills
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
skills.url = (options?: RouteQueryOptions) => {
    return skills.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\SkillsController::skills
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
skills.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: skills.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skills
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
skills.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: skills.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skills
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
const skillsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skills.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skills
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
skillsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skills.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skills
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
skillsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skills.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

skills.form = skillsForm

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
export const skill = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: skill.url(args, options),
    method: 'get',
})

skill.definition = {
    methods: ["get","head"],
    url: '/skills/{skill}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skill.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return skill.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skill.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: skill.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skill.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: skill.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
const skillForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skill.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skillForm.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skill.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skillForm.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skill.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

skill.form = skillForm

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
export const skillOn = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skillOn.url(args, options),
    method: 'post',
})

skillOn.definition = {
    methods: ["post"],
    url: '/skills/{skill}/on',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
skillOn.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return skillOn.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
skillOn.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skillOn.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
const skillOnForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skillOn.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
skillOnForm.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skillOn.url(args, options),
    method: 'post',
})

skillOn.form = skillOnForm

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
export const skillOff = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skillOff.url(args, options),
    method: 'post',
})

skillOff.definition = {
    methods: ["post"],
    url: '/skills/{skill}/off',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
skillOff.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return skillOff.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
skillOff.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skillOff.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
const skillOffForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skillOff.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
skillOffForm.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skillOff.url(args, options),
    method: 'post',
})

skillOff.form = skillOffForm

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
export const account = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: account.url(args, options),
    method: 'get',
})

account.definition = {
    methods: ["get","head"],
    url: '/accounts/{account}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
account.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { account: args }
    }

    if (Array.isArray(args)) {
        args = {
            account: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        account: args.account,
    }

    return account.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
account.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: account.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
account.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: account.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
const accountForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: account.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
accountForm.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: account.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
accountForm.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: account.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

account.form = accountForm

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
export const startDefaults = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startDefaults.url(args, options),
    method: 'post',
})

startDefaults.definition = {
    methods: ["post"],
    url: '/accounts/{account}/start-defaults',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
startDefaults.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { account: args }
    }

    if (Array.isArray(args)) {
        args = {
            account: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        account: args.account,
    }

    return startDefaults.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
startDefaults.post = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startDefaults.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
const startDefaultsForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startDefaults.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
startDefaultsForm.post = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startDefaults.url(args, options),
    method: 'post',
})

startDefaults.form = startDefaultsForm

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
export const rename = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: rename.url(args, options),
    method: 'patch',
})

rename.definition = {
    methods: ["patch"],
    url: '/accounts/{account}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
rename.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { account: args }
    }

    if (Array.isArray(args)) {
        args = {
            account: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        account: args.account,
    }

    return rename.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
rename.patch = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: rename.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
const renameForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rename.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
renameForm.patch = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rename.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

rename.form = renameForm

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
export const startSignIn = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startSignIn.url(options),
    method: 'post',
})

startSignIn.definition = {
    methods: ["post"],
    url: '/accounts/sign-ins',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
startSignIn.url = (options?: RouteQueryOptions) => {
    return startSignIn.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
startSignIn.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startSignIn.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
const startSignInForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startSignIn.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
startSignInForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startSignIn.url(options),
    method: 'post',
})

startSignIn.form = startSignInForm

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:20
* @route '/accounts/{account}/sign-in-again'
*/
export const signInAgain = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signInAgain.url(args, options),
    method: 'post',
})

signInAgain.definition = {
    methods: ["post"],
    url: '/accounts/{account}/sign-in-again',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:20
* @route '/accounts/{account}/sign-in-again'
*/
signInAgain.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { account: args }
    }

    if (Array.isArray(args)) {
        args = {
            account: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        account: args.account,
    }

    return signInAgain.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:20
* @route '/accounts/{account}/sign-in-again'
*/
signInAgain.post = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signInAgain.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:20
* @route '/accounts/{account}/sign-in-again'
*/
const signInAgainForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: signInAgain.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:20
* @route '/accounts/{account}/sign-in-again'
*/
signInAgainForm.post = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: signInAgain.url(args, options),
    method: 'post',
})

signInAgain.form = signInAgainForm

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
export const remove = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

remove.definition = {
    methods: ["delete"],
    url: '/accounts/{account}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
remove.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { account: args }
    }

    if (Array.isArray(args)) {
        args = {
            account: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        account: args.account,
    }

    return remove.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
remove.delete = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
const removeForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
removeForm.delete = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

remove.form = removeForm

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:17
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
export const challenge = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: challenge.url(args, options),
    method: 'post',
})

challenge.definition = {
    methods: ["post"],
    url: '/accounts/sign-ins/{attempt}/challenge',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:17
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
challenge.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { attempt: args }
    }

    if (Array.isArray(args)) {
        args = {
            attempt: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        attempt: args.attempt,
    }

    return challenge.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:17
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
challenge.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: challenge.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:17
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
const challengeForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: challenge.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:17
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
challengeForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: challenge.url(args, options),
    method: 'post',
})

challenge.form = challengeForm

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
export const submitCode = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submitCode.url(args, options),
    method: 'post',
})

submitCode.definition = {
    methods: ["post"],
    url: '/accounts/sign-ins/{attempt}/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
submitCode.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { attempt: args }
    }

    if (Array.isArray(args)) {
        args = {
            attempt: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        attempt: args.attempt,
    }

    return submitCode.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
submitCode.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: submitCode.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
const submitCodeForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: submitCode.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
submitCodeForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: submitCode.url(args, options),
    method: 'post',
})

submitCode.form = submitCodeForm

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:19
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
export const cancelSignIn = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelSignIn.url(args, options),
    method: 'post',
})

cancelSignIn.definition = {
    methods: ["post"],
    url: '/accounts/sign-ins/{attempt}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:19
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
cancelSignIn.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { attempt: args }
    }

    if (Array.isArray(args)) {
        args = {
            attempt: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        attempt: args.attempt,
    }

    return cancelSignIn.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:19
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
cancelSignIn.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelSignIn.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:19
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
const cancelSignInForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelSignIn.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:19
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
cancelSignInForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelSignIn.url(args, options),
    method: 'post',
})

cancelSignIn.form = cancelSignInForm

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profiles
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
export const profiles = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profiles.url(options),
    method: 'get',
})

profiles.definition = {
    methods: ["get","head"],
    url: '/accounts/profiles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profiles
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
profiles.url = (options?: RouteQueryOptions) => {
    return profiles.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profiles
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
profiles.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profiles.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profiles
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
profiles.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profiles.url(options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profiles
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
const profilesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profiles.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profiles
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
profilesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profiles.url(options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profiles
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:17
* @route '/accounts/profiles'
*/
profilesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profiles.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

profiles.form = profilesForm

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
export const profile = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(args, options),
    method: 'get',
})

profile.definition = {
    methods: ["get","head"],
    url: '/accounts/profiles/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profile.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return profile.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profile.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profile.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profile.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
const profileForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profile.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profileForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profile.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfilesController::profile
* @see domain/Profiles/src/Http/Controllers/ProfilesController.php:22
* @route '/accounts/profiles/{profile}'
*/
profileForm.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profile.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

profile.form = profileForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/save'
*/
export const profileStage = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: profileStage.url(args, options),
    method: 'post',
})

profileStage.definition = {
    methods: ["post"],
    url: '/accounts/profiles/{profile}/settings/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/save'
*/
profileStage.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return profileStage.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/save'
*/
profileStage.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: profileStage.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/save'
*/
const profileStageForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: profileStage.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/save'
*/
profileStageForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: profileStage.url(args, options),
    method: 'post',
})

profileStage.form = profileStageForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/apply'
*/
export const profileApply = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: profileApply.url(args, options),
    method: 'post',
})

profileApply.definition = {
    methods: ["post"],
    url: '/accounts/profiles/{profile}/settings/apply',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/apply'
*/
profileApply.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return profileApply.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/apply'
*/
profileApply.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: profileApply.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/apply'
*/
const profileApplyForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: profileApply.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:18
* @route '/accounts/profiles/{profile}/settings/apply'
*/
profileApplyForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: profileApply.url(args, options),
    method: 'post',
})

profileApply.form = profileApplyForm

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
export const skillAccess = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skillAccess.url(args, options),
    method: 'post',
})

skillAccess.definition = {
    methods: ["post"],
    url: '/skills/{skill}/profiles/{profile}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
skillAccess.url = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            skill: args[0],
            profile: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        skill: args.skill,
        profile: args.profile,
    }

    return skillAccess.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
skillAccess.post = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skillAccess.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
const skillAccessForm = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skillAccess.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
skillAccessForm.post = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skillAccess.url(args, options),
    method: 'post',
})

skillAccess.form = skillAccessForm

const accountsNamespace = {
    accounts: Object.assign(accounts, accounts),
    new: Object.assign(newMethod, newMethod),
    renewal: Object.assign(renewal, renewal),
    skills: Object.assign(skills, skills),
    skill: Object.assign(skill, skill),
    skillOn: Object.assign(skillOn, skillOn),
    skillOff: Object.assign(skillOff, skillOff),
    account: Object.assign(account, account),
    startDefaults: Object.assign(startDefaults, startDefaults),
    rename: Object.assign(rename, rename),
    startSignIn: Object.assign(startSignIn, startSignIn),
    signInAgain: Object.assign(signInAgain, signInAgain),
    remove: Object.assign(remove, remove),
    challenge: Object.assign(challenge, challenge),
    submitCode: Object.assign(submitCode, submitCode),
    cancelSignIn: Object.assign(cancelSignIn, cancelSignIn),
    profiles: Object.assign(profiles, profiles),
    profile: Object.assign(profile, profile),
    profileStage: Object.assign(profileStage, profileStage),
    profileApply: Object.assign(profileApply, profileApply),
    skillAccess: Object.assign(skillAccess, skillAccess),
}

export default accountsNamespace
