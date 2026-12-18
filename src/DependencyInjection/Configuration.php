<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\DependencyInjection;

use Atoolo\GraphQL\Search\Query\SearchQueryFactory;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * @codeCoverageIgnore
 */
class Configuration implements ConfigurationInterface
{
    public const NAME = 'atoolo_graphql';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('atoolo_graphql');

        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('graphql_query_dirs')
                    ->info('A list of directories to scan for .graphql query files.'
                        . ' Those will then be loaded and made available to the GraphQLOperationManager.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue([])
                ->end()
                ->integerNode('max_limit')
                    ->info('Upper bound for the limit of the search, suggest, moreLikeThis and'
                        . ' searchEvents queries. A larger limit is reduced to this value.'
                        . ' Raise it in config/packages/atoolo_graphql.yaml if a project needs more'
                        . ' results per request.')
                    ->min(1)
                    ->defaultValue(SearchQueryFactory::DEFAULT_MAX_LIMIT)
                ->end()
            ->end();

        return $treeBuilder;
    }
}
