# A short-lived container that writes the still screens of one version: it has no network, no key and no right. Its
# program reads /in, mounted read only, and writes one file for each screen to /out. PROGRAM=release has it write
# the public copy of finished screens instead.
FROM dunglas/frankenphp:1.14.3-php8.6.1@sha256:277a8773f66749cf56f64d645ac9277797dd9c7c7cc728f4c66eee5bc860143e

COPY src/Still src/Release /opt/still/src/
COPY resources/still/write.sh resources/still/write.php resources/still/release.php resources/still/autoload.php resources/still/shell.html /opt/still/
RUN chmod -R a+rX /opt/still

USER 10001:10001

ENTRYPOINT ["sh", "/opt/still/write.sh"]
