[![codecov](https://codecov.io/gh/sitepark/atoolo-graphql-search-bundle/graph/badge.svg?token=MzRmUFtlBf)](https://codecov.io/gh/sitepark/atoolo-graphql-search-bundle)
![phpstan](https://img.shields.io/badge/PHPStan-level%209-brightgreen)
[![php](https://img.shields.io/badge/PHP-8.1-yellow)](## "is no longer checked automatically")
![php](https://img.shields.io/badge/PHP-8.2-blue)
![php](https://img.shields.io/badge/PHP-8.3-blue)
![php](https://img.shields.io/badge/PHP-8.4-blue)
[![E2E Test](https://github.com/sitepark/atoolo-e2e-test/actions/workflows/e2e-test.yml/badge.svg)](https://github.com/sitepark/atoolo-e2e-test/actions/workflows/e2e-test.yml)

# Atoolo GraphQL search bundle

This bundle extends the GraphQL interface with a search.

- [Bundle-Documentation](https://sitepark.github.io/atoolo-docs/develop/bundles/graphql-search/)
- [GraphQL queries](https://sitepark.github.io/atoolo-docs/develop/graphql/search/)

## Configuration

`config/packages/atoolo_graphql.yaml`:

```yaml
atoolo_graphql:
    graphql_query_dirs:
        - '%kernel.project_dir%/src/resources/graphql/queries'
    # Upper bound for the limit of search, suggest, moreLikeThis and
    # searchEvents. A larger limit is reduced to this value. Default: 100
    max_limit: 100
```

All options with their defaults: `bin/console config:dump-reference atoolo_graphql`

