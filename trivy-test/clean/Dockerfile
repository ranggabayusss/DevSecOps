
# Download library Log4j versi yang sudah diperbaiki
FROM alpine:3.20 AS download

ARG LOG4J_VERSION=2.25.2

RUN apk add --no-cache curl \
    && curl -fsS --proto '=https' --tlsv1.2 \
    -o /log4j-core.jar \
    https://repo.maven.apache.org/maven2/org/apache/logging/log4j/log4j-core/${LOG4J_VERSION}/log4j-core-${LOG4J_VERSION}.jar

# Final image hanya berisi file library
FROM scratch

COPY --from=download /log4j-core.jar /app/log4j-core.jar
USER 65532:65532
