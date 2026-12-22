
FROM alpine:3.20 AS download

ARG LOG4J_VERSION=2.14.1

RUN apk add --no-cache curl \
    && curl -fsS --proto '=https' --tlsv1.2 \
    -o /log4j-core.jar \
    https://repo.maven.apache.org/maven2/org/apache/logging/log4j/log4j-core/${LOG4J_VERSION}/log4j-core-${LOG4J_VERSION}.jar

FROM scratch

COPY --from=download /log4j-core.jar /app/log4j-core.jar
USER 65532:65532
