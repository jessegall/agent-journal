<?php

declare(strict_types=1);

/*
 * The kits, tools and install steps this release of the journal ships, each listed after the entries it names. A pin
 * names the entry of this release; the import maps it to the revision the catalogue holds. An install step's recipe
 * digest names its reviewed folder under resources/steps/<key>.
 */
return [
    [
        'key' => 'search-tools',
        'name' => 'Search tools',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'shipped',
                'recipeDigest' => '53fb4e48eff9a2cd6c597f85a1ff78c85b286e5c347b46204d897d7deb91b073',
                'inputs' => [
                    'exports' => [
                        'rg' => '/opt/programs/search-tools/bin/rg',
                        'fd' => '/opt/programs/search-tools/bin/fd',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'rg',
        'name' => 'ripgrep',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'search-tools',
                    'version' => 1,
                ],
                'programs' => ['rg' => 'rg'],
                'arguments' => ['--version'],
                'group' => 'Search',
            ],
        ],
    ],
    [
        'key' => 'fd',
        'name' => 'fd',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'search-tools',
                    'version' => 1,
                ],
                'programs' => ['fd' => 'fd'],
                'arguments' => ['--version'],
                'group' => 'Search',
            ],
        ],
    ],
    [
        'key' => 'search',
        'name' => 'Search',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'rg',
                        'version' => 1,
                    ],
                    [
                        'key' => 'fd',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'build',
            ],
        ],
    ],
    [
        'key' => 'python-runtime',
        'name' => 'Python runtime',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'shipped',
                'recipeDigest' => 'f2a86740881b8dbbcff9f1a91f81447e6b8a0e29d9f8ddc984c80fc2a40a1ecf',
                'inputs' => [
                    'exports' => [
                        'python' => '/opt/programs/python-runtime/python/bin/python3',
                        'python3' => '/opt/programs/python-runtime/python/bin/python3',
                        'pip' => '/opt/programs/python-runtime/launchers/pip',
                        'pip3' => '/opt/programs/python-runtime/launchers/pip3',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'python',
        'name' => 'Python',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'python-runtime',
                    'version' => 1,
                ],
                'programs' => [
                    'python' => 'python',
                    'python3' => 'python3',
                ],
                'arguments' => ['-c', 'import ssl, pip, sys; print(sys.version)'],
                'group' => 'Python',
            ],
        ],
    ],
    [
        'key' => 'pip',
        'name' => 'pip',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'python-runtime',
                    'version' => 1,
                ],
                'programs' => [
                    'pip' => 'pip',
                    'pip3' => 'pip3',
                ],
                'arguments' => ['--version'],
                'group' => 'Python',
            ],
        ],
    ],
    [
        'key' => 'python-toolkit',
        'name' => 'Python',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'python',
                        'version' => 1,
                    ],
                    [
                        'key' => 'pip',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'agent-base',
        'name' => 'Agent image',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'base',
                'recipeDigest' => '67ab277fa059678824f45195289a8dccc8049b12f04469ecae89393dfd54b796',
                'inputs' => [
                    'exports' => [
                        'curl' => '/usr/bin/curl',
                        'docker' => '/usr/bin/docker',
                        'gh' => '/usr/local/bin/gh',
                        'git' => '/usr/bin/git',
                        'jq' => '/usr/bin/jq',
                        'make' => '/usr/bin/make',
                        'node' => '/usr/local/bin/node',
                        'npm' => '/usr/local/bin/npm',
                        'npx' => '/usr/local/bin/npx',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'curl',
        'name' => 'curl',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['curl' => 'curl'],
                'arguments' => ['--version'],
                'group' => 'Web',
            ],
        ],
    ],
    [
        'key' => 'git',
        'name' => 'git',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['git' => 'git'],
                'arguments' => ['--version'],
                'group' => 'Web',
            ],
        ],
    ],
    [
        'key' => 'gh',
        'name' => 'GitHub CLI',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['gh' => 'gh'],
                'arguments' => ['--version'],
                'group' => 'GitHub',
            ],
        ],
    ],
    [
        'key' => 'jq',
        'name' => 'jq',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['jq' => 'jq'],
                'arguments' => ['--version'],
                'group' => 'Web',
            ],
        ],
    ],
    [
        'key' => 'node',
        'name' => 'node',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['node' => 'node'],
                'arguments' => ['--version'],
                'group' => 'JavaScript',
            ],
        ],
    ],
    [
        'key' => 'npm',
        'name' => 'npm',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['npm' => 'npm'],
                'arguments' => ['--version'],
                'group' => 'JavaScript',
            ],
        ],
    ],
    [
        'key' => 'npx',
        'name' => 'npx',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['npx' => 'npx'],
                'arguments' => ['--version'],
                'group' => 'JavaScript',
            ],
        ],
    ],
    [
        'key' => 'php-install',
        'name' => 'PHP',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '656277eba3e15b9d25b0ebce4adc2196cc66d7f68628b574fb22bb70f9dfa659',
                'inputs' => [
                    'lines' => "RUN apt-get update \\\n"
                        .' && apt-get install -y --no-install-recommends php-cli php-mbstring php-xml'
                        ." php-curl php-zip unzip \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['php' => 'php'],
                ],
            ],
        ],
    ],
    [
        'key' => 'php',
        'name' => 'php',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'php-install',
                    'version' => 1,
                ],
                'programs' => ['php' => 'php'],
                'arguments' => ['--version'],
                'group' => 'PHP',
            ],
        ],
    ],
    [
        'key' => 'php-8-6-install',
        'name' => 'PHP 8.6',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '09aec3b3ec7c1b968a94ea780b7b0fecb3268a8667cc1893d1c345f69b527c9d',
                'inputs' => [
                    'lines' => "RUN curl -fsSLo /usr/share/keyrings/sury-php.gpg https://packages.sury.org/php/apt.gpg \\\n"
                        ." && . /etc/os-release \\\n"
                        .' && echo "deb [signed-by=/usr/share/keyrings/sury-php.gpg] https://packages.sury.org/php/'
                        ." \${VERSION_CODENAME} main\" > /etc/apt/sources.list.d/sury-php.list \\\n"
                        ." && apt-get update \\\n"
                        .' && apt-get install -y --no-install-recommends php8.6-cli php8.6-bcmath php8.6-curl'
                        .' php8.6-intl php8.6-mbstring php8.6-pgsql php8.6-redis php8.6-sqlite3 php8.6-xml php8.6-zip'
                        ." unzip \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['php' => 'php'],
                ],
            ],
        ],
    ],
    [
        'key' => 'php-8-6',
        'name' => 'php 8.6',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'php-8-6-install',
                    'version' => 1,
                ],
                'programs' => ['php' => 'php'],
                'arguments' => ['--version'],
                'group' => 'PHP',
            ],
        ],
    ],
    [
        'key' => 'composer-install',
        'name' => 'Composer',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => 'dca97eb500e54874d791bcb5878caf70a145b3a3cc848fabaa436fd6bd650565',
                'inputs' => [
                    'lines' => 'COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer',
                    'exports' => ['composer' => 'composer'],
                ],
            ],
        ],
    ],
    [
        'key' => 'composer',
        'name' => 'composer',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'composer-install',
                    'version' => 1,
                ],
                'programs' => ['composer' => 'composer'],
                'arguments' => ['--version'],
                'group' => 'PHP',
            ],
        ],
    ],
    [
        'key' => 'pnpm-install',
        'name' => 'pnpm',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '599d10209d3224af0d952f04ad68eef196e027f500e327fa3480222950daff27',
                'inputs' => [
                    'lines' => 'RUN npm install -g pnpm@10',
                    'exports' => ['pnpm' => 'pnpm'],
                ],
            ],
        ],
    ],
    [
        'key' => 'pnpm',
        'name' => 'pnpm',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'pnpm-install',
                    'version' => 1,
                ],
                'programs' => ['pnpm' => 'pnpm'],
                'arguments' => ['--version'],
                'group' => 'Node',
            ],
        ],
    ],
    [
        'key' => 'go-install',
        'name' => 'Go',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '12d25b8a40f1a9af75ef5c4198fa8cd887696a4ed3c49a5824a1980e8e091280',
                'inputs' => [
                    'lines' => "COPY --from=golang:1.25 /usr/local/go /usr/local/go\n"
                        .'ENV PATH=$PATH:/usr/local/go/bin',
                    'exports' => ['go' => 'go'],
                ],
            ],
        ],
    ],
    [
        'key' => 'go',
        'name' => 'go',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'go-install',
                    'version' => 1,
                ],
                'programs' => ['go' => 'go'],
                'arguments' => ['version'],
                'group' => 'Go',
            ],
        ],
    ],
    [
        'key' => 'rust-install',
        'name' => 'Rust',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => 'd4731456d9478008a6689b2df8928ed4f824d51e71916826986e3804bdd3afc4',
                'inputs' => [
                    'lines' => 'ENV RUSTUP_HOME=/usr/local/rustup CARGO_HOME=/usr/local/cargo'
                        ." PATH=\$PATH:/usr/local/cargo/bin\n"
                        .'RUN curl -fsSL https://sh.rustup.rs | sh -s -- -y --no-modify-path --profile'
                        ." minimal \\\n"
                        .' && chmod -R a+w /usr/local/rustup /usr/local/cargo',
                    'exports' => [
                        'cargo' => 'cargo',
                        'rustc' => 'rustc',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'cargo',
        'name' => 'cargo',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'rust-install',
                    'version' => 1,
                ],
                'programs' => [
                    'cargo' => 'cargo',
                    'rustc' => 'rustc',
                ],
                'arguments' => ['--version'],
                'group' => 'Rust',
            ],
        ],
    ],
    [
        'key' => 'java-install',
        'name' => 'Java',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '06674a831572f3a00bf79fa555965567ddef6844af4752b6059f7ad8c97e67c0',
                'inputs' => [
                    'lines' => 'COPY --from=eclipse-temurin:25-jdk@sha256:'
                        .'a3004be8af9de358fb952d3535a3c3475d16d32430b9dff29f91a6fb8f9c8677'
                        ." /opt/java/openjdk /usr/local/java\n"
                        .'ENV JAVA_HOME=/usr/local/java PATH=$PATH:/usr/local/java/bin',
                    'exports' => [
                        'java' => 'java',
                        'javac' => 'javac',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'java',
        'name' => 'java',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'java-install',
                    'version' => 1,
                ],
                'programs' => [
                    'java' => 'java',
                    'javac' => 'javac',
                ],
                'arguments' => ['--version'],
                'group' => 'Java',
            ],
        ],
    ],
    [
        'key' => 'maven-install',
        'name' => 'Maven',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [
                    [
                        'key' => 'java-install',
                        'version' => 1,
                    ],
                ],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '369bb0959c37bf4e7711c641a591117ad77d9aada245dd1ea23736834a9026f2',
                'inputs' => [
                    'lines' => 'COPY --from=maven:3.9-eclipse-temurin-25@sha256:'
                        .'93b8a14ea2f412782e4e842651273b4d903e35cc496284f178fbbe2d67d00976'
                        ." /usr/share/maven /usr/local/maven\n"
                        .'ENV PATH=$PATH:/usr/local/maven/bin',
                    'exports' => ['mvn' => 'mvn'],
                ],
            ],
        ],
    ],
    [
        'key' => 'mvn',
        'name' => 'mvn',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'maven-install',
                    'version' => 1,
                ],
                'programs' => ['mvn' => 'mvn'],
                'arguments' => ['--version'],
                'group' => 'Java',
            ],
        ],
    ],
    [
        'key' => 'gradle-install',
        'name' => 'Gradle',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [
                    [
                        'key' => 'java-install',
                        'version' => 1,
                    ],
                ],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => 'fa1e50f10abcf1ab40f06bc17ab858624bd90f79939f0edb11aa9a6e42665129',
                'inputs' => [
                    'lines' => 'COPY --from=gradle:9-jdk25@sha256:'
                        .'252142bf1c383d09281569bafad41e4cd4e5bb1e08f275fe3e735adb761e20e4'
                        ." /opt/gradle /usr/local/gradle\n"
                        .'ENV PATH=$PATH:/usr/local/gradle/bin',
                    'exports' => ['gradle' => 'gradle'],
                ],
            ],
        ],
    ],
    [
        'key' => 'gradle',
        'name' => 'gradle',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'gradle-install',
                    'version' => 1,
                ],
                'programs' => ['gradle' => 'gradle'],
                'arguments' => ['--version'],
                'group' => 'Java',
            ],
        ],
    ],
    [
        'key' => 'dotnet-install',
        'name' => '.NET',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '7bfae1968f75d80196bda54a92f214e4ebac7bacdf1335d03cef46bf38ce7c56',
                'inputs' => [
                    'lines' => "RUN apt-get update && apt-get install -y --no-install-recommends \\\n"
                        ." \"\$(apt-cache search --names-only '^libicu[0-9]+\$' | cut -d ' ' -f 1 | head -n 1)\" \\\n"
                        ." && rm -rf /var/lib/apt/lists/*\n"
                        .'COPY --from=mcr.microsoft.com/dotnet/sdk:10.0@sha256:'
                        .'20ea3ff66cb468380b277c332b64cf816a385e44179a11f43fbd9385de4b0f60'
                        ." /usr/share/dotnet /usr/local/dotnet\n"
                        .'ENV DOTNET_ROOT=/usr/local/dotnet DOTNET_CLI_TELEMETRY_OPTOUT=1 DOTNET_NOLOGO=1'
                        .' DOTNET_SKIP_WORKLOAD_INTEGRITY_CHECK=1 DOTNET_GENERATE_ASPNET_CERTIFICATE=false'
                        .' PATH=$PATH:/usr/local/dotnet',
                    'exports' => ['dotnet' => 'dotnet'],
                ],
            ],
        ],
    ],
    [
        'key' => 'dotnet',
        'name' => 'dotnet',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'dotnet-install',
                    'version' => 1,
                ],
                'programs' => ['dotnet' => 'dotnet'],
                'arguments' => ['--version'],
                'group' => '.NET',
            ],
        ],
    ],
    [
        'key' => 'postgres-client-install',
        'name' => 'Postgres client',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '3a9759e4d4d1e928f969449c2af312993a292ac1bdb7cae15a62e88cc61abac7',
                'inputs' => [
                    'lines' => "RUN apt-get update \\\n"
                        ." && apt-get install -y --no-install-recommends postgresql-client \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => [
                        'psql' => 'psql',
                        'pg_restore' => 'pg_restore',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'psql',
        'name' => 'psql',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'postgres-client-install',
                    'version' => 1,
                ],
                'programs' => ['psql' => 'psql'],
                'arguments' => ['--version'],
                'group' => 'Postgres',
            ],
        ],
    ],
    [
        'key' => 'pg-restore',
        'name' => 'pg_restore',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'postgres-client-install',
                    'version' => 1,
                ],
                'programs' => ['pg_restore' => 'pg_restore'],
                'arguments' => ['--version'],
                'group' => 'Postgres',
            ],
        ],
    ],
    [
        'key' => 'mysql-client-install',
        'name' => 'MySQL client',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => 'fd96f5843d88b754e452e2e13561447ffb801b374681cd7d0ea961033c154712',
                'inputs' => [
                    'lines' => "RUN apt-get update \\\n"
                        ." && apt-get install -y --no-install-recommends default-mysql-client \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['mysql' => 'mysql'],
                ],
            ],
        ],
    ],
    [
        'key' => 'mysql',
        'name' => 'mysql',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'mysql-client-install',
                    'version' => 1,
                ],
                'programs' => ['mysql' => 'mysql'],
                'arguments' => ['--version'],
                'group' => 'MySQL',
            ],
        ],
    ],
    [
        'key' => 'redis-client-install',
        'name' => 'Redis client',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '5e8fb1aed7555f252898a40907496f88c1a2f31b6258b2dee236c5c868b71f73',
                'inputs' => [
                    'lines' => "RUN apt-get update \\\n"
                        ." && apt-get install -y --no-install-recommends redis-tools \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['redis-cli' => 'redis-cli'],
                ],
            ],
        ],
    ],
    [
        'key' => 'redis-cli',
        'name' => 'redis-cli',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'redis-client-install',
                    'version' => 1,
                ],
                'programs' => ['redis-cli' => 'redis-cli'],
                'arguments' => ['--version'],
                'group' => 'Redis',
            ],
        ],
    ],
    [
        'key' => 'aws-install',
        'name' => 'AWS CLI',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => 'f61c4db22798aa4b75ddf9576ef3926ce8d5fb20e02e97f0ece2c620c2b2831a',
                'inputs' => [
                    'lines' => "RUN apt-get update && apt-get install -y --no-install-recommends unzip \\\n"
                        .' && curl -fsSL "https://awscli.amazonaws.com/awscli-exe-linux-$(uname -m).zip"'
                        ." -o /tmp/aws.zip \\\n"
                        ." && unzip -q /tmp/aws.zip -d /tmp && /tmp/aws/install \\\n"
                        .' && rm -rf /tmp/aws /tmp/aws.zip /var/lib/apt/lists/*',
                    'exports' => ['aws' => 'aws'],
                ],
            ],
        ],
    ],
    [
        'key' => 'aws',
        'name' => 'aws',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'aws-install',
                    'version' => 1,
                ],
                'programs' => ['aws' => 'aws'],
                'arguments' => ['--version'],
                'group' => 'AWS',
            ],
        ],
    ],
    [
        'key' => 'gcloud-install',
        'name' => 'Google Cloud CLI',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '89d41bcc59cd9b2a2068fc68a585a8ce6666adf9035831641898aa0c95549605',
                'inputs' => [
                    'lines' => "RUN apt-get update && apt-get install -y --no-install-recommends gnupg \\\n"
                        .' && curl -fsSL https://packages.cloud.google.com/apt/doc/apt-key.gpg | gpg'
                        ." --dearmor -o /usr/share/keyrings/google-cloud.gpg \\\n"
                        .' && echo "deb [signed-by=/usr/share/keyrings/google-cloud.gpg]'
                        .' https://packages.cloud.google.com/apt cloud-sdk main" >'
                        ." /etc/apt/sources.list.d/google-cloud.list \\\n"
                        .' && apt-get update && apt-get install -y --no-install-recommends'
                        ." google-cloud-cli \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['gcloud' => 'gcloud'],
                ],
            ],
        ],
    ],
    [
        'key' => 'gcloud',
        'name' => 'gcloud',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'gcloud-install',
                    'version' => 1,
                ],
                'programs' => ['gcloud' => 'gcloud'],
                'arguments' => ['--version'],
                'group' => 'Google Cloud',
            ],
        ],
    ],
    [
        'key' => 'az-install',
        'name' => 'Azure CLI',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '5e6a7d2f0f82d8ab64e4fa87a27bd53a5ea6e47525fea27d73f74eddfb47dd76',
                'inputs' => [
                    'lines' => "RUN curl -fsSL https://aka.ms/InstallAzureCLIDeb | bash \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['az' => 'az'],
                ],
            ],
        ],
    ],
    [
        'key' => 'az',
        'name' => 'az',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'az-install',
                    'version' => 1,
                ],
                'programs' => ['az' => 'az'],
                'arguments' => ['--version'],
                'group' => 'Azure',
            ],
        ],
    ],
    [
        'key' => 'gh-install',
        'name' => 'GitHub CLI',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '67454c6ad44da5de5b4f38a0fa8fbc324749d6b110772b8ab8868092fe448493',
                'inputs' => [
                    'lines' => "RUN apt-get update && apt-get install -y --no-install-recommends gnupg \\\n"
                        .' && curl -fsSL https://cli.github.com/packages/githubcli-archive-keyring.gpg |'
                        ." gpg --dearmor -o /usr/share/keyrings/github-cli.gpg \\\n"
                        .' && echo "deb [signed-by=/usr/share/keyrings/github-cli.gpg]'
                        .' https://cli.github.com/packages stable main" >'
                        ." /etc/apt/sources.list.d/github-cli.list \\\n"
                        ." && apt-get update && apt-get install -y --no-install-recommends gh \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['gh' => 'gh'],
                ],
            ],
        ],
    ],
    [
        'key' => 'gh',
        'name' => 'gh',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'gh-install',
                    'version' => 1,
                ],
                'programs' => ['gh' => 'gh'],
                'arguments' => ['--version'],
                'group' => 'GitHub',
            ],
        ],
    ],
    [
        'key' => 'terraform-install',
        'name' => 'Terraform',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '45c01fc7efcc3c92ca042cdd396b0373da885be8fc7e7b312295348c5e3e18e3',
                'inputs' => [
                    'lines' => "RUN apt-get update && apt-get install -y --no-install-recommends gnupg \\\n"
                        .' && curl -fsSL https://apt.releases.hashicorp.com/gpg | gpg --dearmor -o'
                        ." /usr/share/keyrings/hashicorp.gpg \\\n"
                        .' && echo "deb [signed-by=/usr/share/keyrings/hashicorp.gpg]'
                        .' https://apt.releases.hashicorp.com $(. /etc/os-release && echo'
                        ." \$VERSION_CODENAME) main\" > /etc/apt/sources.list.d/hashicorp.list \\\n"
                        ." && apt-get update && apt-get install -y --no-install-recommends terraform \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['terraform' => 'terraform'],
                ],
            ],
        ],
    ],
    [
        'key' => 'terraform',
        'name' => 'terraform',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'terraform-install',
                    'version' => 1,
                ],
                'programs' => ['terraform' => 'terraform'],
                'arguments' => ['version'],
                'group' => 'Terraform',
            ],
        ],
    ],
    [
        'key' => 'yq-install',
        'name' => 'yq',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => 'd3baa199efc07b210862b39fcdb1c83d8d335ddde203f325141218e99097f49c',
                'inputs' => [
                    'lines' => 'RUN curl -fsSL'
                        .' "https://github.com/mikefarah/yq/releases/download/v4.44.3/yq_linux_$(dpkg'
                        ." --print-architecture)\" \\\n"
                        .' -o /usr/local/bin/yq && chmod 0755 /usr/local/bin/yq',
                    'exports' => ['yq' => 'yq'],
                ],
            ],
        ],
    ],
    [
        'key' => 'yq',
        'name' => 'yq',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'yq-install',
                    'version' => 1,
                ],
                'programs' => ['yq' => 'yq'],
                'arguments' => ['--version'],
                'group' => 'JSON and YAML',
            ],
        ],
    ],
    [
        'key' => 'git-lfs-install',
        'name' => 'Git LFS',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '06a3d6733311efbf40603f650072ba55d745770b887416773b5021c203ee0bdb',
                'inputs' => [
                    'lines' => "RUN apt-get update \\\n"
                        ." && apt-get install -y --no-install-recommends git-lfs \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => ['git-lfs' => 'git-lfs'],
                ],
            ],
        ],
    ],
    [
        'key' => 'git-lfs',
        'name' => 'git-lfs',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'git-lfs-install',
                    'version' => 1,
                ],
                'programs' => ['git-lfs' => 'git-lfs'],
                'arguments' => ['version'],
                'group' => 'Git',
            ],
        ],
    ],
    [
        'key' => 'kubectl-install',
        'name' => 'kubectl',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '2e6b306167519f4541911d060ebd55fe60bc5d05686dd8f70a4e8d2313f0b785',
                'inputs' => [
                    'lines' => 'RUN curl -fsSL "https://dl.k8s.io/release/v1.31.0/bin/linux/$(dpkg'
                        ." --print-architecture)/kubectl\" \\\n"
                        .' -o /usr/local/bin/kubectl && chmod 0755 /usr/local/bin/kubectl',
                    'exports' => ['kubectl' => 'kubectl'],
                ],
            ],
        ],
    ],
    [
        'key' => 'kubectl',
        'name' => 'kubectl',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'kubectl-install',
                    'version' => 1,
                ],
                'programs' => ['kubectl' => 'kubectl'],
                'arguments' => ['version', '--client'],
                'group' => 'Kubernetes',
            ],
        ],
    ],
    [
        'key' => 'helm-install',
        'name' => 'Helm',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '187c5d902a07dc54a18ab41bc9c66612ddf99f0ac904bf537ae63f6db27cf9f4',
                'inputs' => [
                    'lines' => 'RUN curl -fsSL'
                        .' https://raw.githubusercontent.com/helm/helm/main/scripts/get-helm-3 | bash',
                    'exports' => ['helm' => 'helm'],
                ],
            ],
        ],
    ],
    [
        'key' => 'helm',
        'name' => 'helm',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'helm-install',
                    'version' => 1,
                ],
                'programs' => ['helm' => 'helm'],
                'arguments' => ['version'],
                'group' => 'Kubernetes',
            ],
        ],
    ],
    [
        'key' => 'make',
        'name' => 'make',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['make' => 'make'],
                'arguments' => ['--version'],
                'group' => 'Build',
            ],
        ],
    ],
    [
        'key' => 'docker',
        'name' => 'docker',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'agent-base',
                    'version' => 1,
                ],
                'programs' => ['docker' => 'docker'],
                'arguments' => ['--version'],
                'group' => 'Containers',
            ],
        ],
    ],
    [
        'key' => 'web-basics',
        'name' => 'Web basics',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'curl',
                        'version' => 1,
                    ],
                    [
                        'key' => 'jq',
                        'version' => 1,
                    ],
                    [
                        'key' => 'git',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'build',
            ],
        ],
    ],
    [
        'key' => 'javascript',
        'name' => 'Node',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'node',
                        'version' => 1,
                    ],
                    [
                        'key' => 'npm',
                        'version' => 1,
                    ],
                    [
                        'key' => 'npx',
                        'version' => 1,
                    ],
                    [
                        'key' => 'pnpm',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'web-development',
        'name' => 'Web development',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [],
                'includes' => [
                    [
                        'key' => 'web-basics',
                        'version' => 1,
                    ],
                    [
                        'key' => 'javascript',
                        'version' => 1,
                    ],
                ],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'php-toolkit',
        'name' => 'PHP',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'php',
                        'version' => 1,
                    ],
                    [
                        'key' => 'composer',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'php-8-6-toolkit',
        'name' => 'PHP 8.6',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'php-8-6',
                        'version' => 1,
                    ],
                    [
                        'key' => 'composer',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'go-toolkit',
        'name' => 'Go',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'go',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'rust-toolkit',
        'name' => 'Rust',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'cargo',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'java-toolkit',
        'name' => 'Java',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'java',
                        'version' => 1,
                    ],
                    [
                        'key' => 'mvn',
                        'version' => 1,
                    ],
                    [
                        'key' => 'gradle',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'dotnet-toolkit',
        'name' => '.NET',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'dotnet',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'languages',
            ],
        ],
    ],
    [
        'key' => 'postgres-client',
        'name' => 'Postgres client',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'psql',
                        'version' => 1,
                    ],
                    [
                        'key' => 'pg-restore',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'databases',
            ],
        ],
    ],
    [
        'key' => 'mysql-client',
        'name' => 'MySQL client',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'mysql',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'databases',
            ],
        ],
    ],
    [
        'key' => 'redis-client',
        'name' => 'Redis client',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'redis-cli',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'databases',
            ],
        ],
    ],
    [
        'key' => 'aws-toolkit',
        'name' => 'AWS',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'aws',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'cloud',
            ],
        ],
    ],
    [
        'key' => 'google-cloud',
        'name' => 'Google Cloud',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'gcloud',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'cloud',
            ],
        ],
    ],
    [
        'key' => 'azure',
        'name' => 'Azure',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'az',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'cloud',
            ],
        ],
    ],
    [
        'key' => 'github',
        'name' => 'GitHub',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'gh',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'cloud',
            ],
        ],
    ],
    [
        'key' => 'terraform-toolkit',
        'name' => 'Terraform',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'terraform',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'cloud',
            ],
        ],
    ],
    [
        'key' => 'make-toolkit',
        'name' => 'Make',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'make',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'build',
            ],
        ],
    ],
    [
        'key' => 'json-and-yaml',
        'name' => 'JSON and YAML',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'jq',
                        'version' => 1,
                    ],
                    [
                        'key' => 'yq',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'build',
            ],
        ],
    ],
    [
        'key' => 'git-lfs-toolkit',
        'name' => 'Git LFS',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'git-lfs',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'build',
            ],
        ],
    ],
    [
        'key' => 'docker-cli',
        'name' => 'Docker CLI',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'docker',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'containers',
            ],
        ],
    ],
    [
        'key' => 'kubernetes',
        'name' => 'Kubernetes',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'kubectl',
                        'version' => 1,
                    ],
                    [
                        'key' => 'helm',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'containers',
            ],
        ],
    ],
    [
        'key' => 'ssh-install',
        'name' => 'SSH client',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                'recipeDigest' => '160ed576bf5c4cb092267da4e4d71cd2af7d5f3e41d3774e04764eedda970411',
                'inputs' => [
                    'lines' => "RUN apt-get update \\\n"
                        ." && apt-get install -y --no-install-recommends openssh-client \\\n"
                        .' && rm -rf /var/lib/apt/lists/*',
                    'exports' => [
                        'scp' => 'scp',
                        'sftp' => 'sftp',
                        'ssh' => 'ssh',
                        'ssh-add' => 'ssh-add',
                        'ssh-agent' => 'ssh-agent',
                        'ssh-keygen' => 'ssh-keygen',
                        'ssh-keyscan' => 'ssh-keyscan',
                    ],
                ],
            ],
        ],
    ],
    [
        'key' => 'ssh',
        'name' => 'SSH',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'ssh-install',
                    'version' => 1,
                ],
                'programs' => [
                    'ssh' => 'ssh',
                    'scp' => 'scp',
                    'sftp' => 'sftp',
                    'ssh-add' => 'ssh-add',
                    'ssh-agent' => 'ssh-agent',
                    'ssh-keygen' => 'ssh-keygen',
                    'ssh-keyscan' => 'ssh-keyscan',
                ],
                'arguments' => ['-V'],
                'group' => 'SSH',
            ],
        ],
    ],
    [
        'key' => 'ssh-toolkit',
        'name' => 'SSH',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'ssh',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'cloud',
            ],
        ],
    ],
    [
        'key' => 'github',
        'name' => 'GitHub',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'gh',
                        'version' => 1,
                    ],
                    [
                        'key' => 'git',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'cloud',
            ],
        ],
    ],
    [
        'key' => 'browser',
        'name' => 'Browser',
        'definition' => [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => ['linux/amd64', 'linux/arm64'],
                'source' => 'lines',
                // The agent owns the browsers' folder, so a project with its own Playwright can add its browser there.
                'recipeDigest' => '997a7366389ae8207f29215088a1a93570a5abe72894a82a2038a9e112b4d117',
                'inputs' => [
                    'lines' => "ENV PLAYWRIGHT_BROWSERS_PATH=/opt/playwright\n"
                        ."RUN npm install --global playwright@1.66.1 \\\n"
                        ." && playwright install --with-deps --only-shell chromium \\\n"
                        ." && chown -R agent:agent /opt/playwright \\\n"
                        .' && rm -rf /var/lib/apt/lists/* /root/.npm',
                    'exports' => ['playwright' => 'playwright'],
                ],
            ],
        ],
    ],
    [
        'key' => 'playwright',
        'name' => 'Browser',
        'definition' => [
            'type' => 'tool',
            'value' => [
                'step' => [
                    'key' => 'browser',
                    'version' => 1,
                ],
                'programs' => ['playwright' => 'playwright'],
                'arguments' => ['screenshot', 'about:blank', '/tmp/playwright-check.png'],
                'group' => 'Browser',
            ],
        ],
    ],
    [
        'key' => 'browser-toolkit',
        'name' => 'Browser',
        'definition' => [
            'type' => 'toolkit',
            'value' => [
                'tools' => [
                    [
                        'key' => 'playwright',
                        'version' => 1,
                    ],
                ],
                'includes' => [],
                'group' => 'build',
            ],
        ],
    ],
];
