<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Types;

/**
 * AI content labeling of an image: the notice the editors maintain in a CMS
 * config, referenced by the image.
 *
 * @codeCoverageIgnore
 */
class AiLabeling
{
    /**
     * @param string $key key of the kind of AI labeling, e.g. an IPTC
     *   digital source type such as `trainedAlgorithmicMedia`
     * @param string $title title of the notice
     * @param string $description text of the notice as HTML
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $description,
    ) {}
}
