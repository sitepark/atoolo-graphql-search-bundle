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
     * @param string $id key of the labeling, the same for all images that
     *   share the notice, e.g. `trainedAlgorithmicMedia`
     * @param string $title title of the notice
     * @param string $description text of the notice as HTML
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $description,
    ) {}
}
