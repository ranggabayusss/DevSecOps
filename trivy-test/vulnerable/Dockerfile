
# Download library Log4j versi rentan pada build stage
FROM alpine:3.20 AS download

ARG LOG4J_VERSION=2.14.1

RUN wget -O /log4j-core.jar \
    https://repo.maven.apache.org/maven2/org/apache/logging/log4j/log4j-core/${LOG4J_VERSION}/log4j-core-${LOG4J_VERSION}.jar

# Final image hanya berisi file library
FROM scratch

COPY --from=download /log4j-core.jar /app/log4j-core.jar
