<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Query;

use Atoolo\GraphQL\Search\Input\SuggestInput;
use Atoolo\Resource\ResourceLanguage;
use Atoolo\Search\Dto\Search\Query\SuggestQuery;

class SuggestQueryFactory
{
    private readonly FilterListFactory $filterFactory;

    public function __construct(
        private readonly int $maxLimit = SearchQueryFactory::DEFAULT_MAX_LIMIT,
    ) {
        $this->filterFactory = new FilterListFactory();
    }
    public function create(SuggestInput $input): SuggestQuery
    {
        $filterList = [];
        if (isset($input->filter)) {
            foreach ($this->filterFactory->create($input->filter) as $filter) {
                $filterList[] = $filter;
            }
        }

        return new SuggestQuery(
            $input->text,
            ResourceLanguage::of($input->lang),
            $filterList,
            min($input->limit ?? 10, $this->maxLimit),
            $input->archive ?? false,
            $input->minHitCount ?? 0,
        );
    }
}
