# A short-lived container that writes the still screens of one version: it has no network, no key and no right. Its
# program reads /in, mounted read only, and writes one file for each screen to /out. PROGRAM=release has it write
# the public copy of finished screens instead, and PROGRAM=play the one playing file of all screens.
FROM dunglas/frankenphp:1.14.3-php8.6.1@sha256:277a8773f66749cf56f64d645ac9277797dd9c7c7cc728f4c66eee5bc860143e

# The classes of the journal its program uses. The build takes each along under shared/, by its own path:
# Shares: app/Engine/Domains/Concerns/ComparesSelf.php
# Shares: app/Engine/Options/None.php
# Shares: app/Engine/Options/Option.php
# Shares: app/Engine/Options/Some.php
# Shares: vendor/phpoption/phpoption/src/PhpOption/None.php
# Shares: vendor/phpoption/phpoption/src/PhpOption/Option.php
# Shares: vendor/phpoption/phpoption/src/PhpOption/Some.php
COPY shared /opt/still/shared/
COPY src/Still src/Release /opt/still/src/
COPY resources/still/write.sh resources/still/write.php resources/still/release.php resources/still/autoload.php resources/still/shell.html /opt/still/
COPY resources/still/play.php resources/still/play.html resources/still/play.js /opt/still/
COPY resources/still/play-public.php resources/still/play-public.html resources/still/play-public.js /opt/still/
RUN chmod -R a+rX /opt/still

USER 10001:10001

ENTRYPOINT ["sh", "/opt/still/write.sh"]
