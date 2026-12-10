<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Dto;

use Atoolo\Resource\ResourceLanguage;

/**
 * Reference to the AI content labeling of an image as the CMS aggregates it
 * into the image data, together with the language of the resource. The
 * labeling itself is only loaded when the field `aiLabeling` is queried.
 *
 * @codeCoverageIgnore
 */
class AiLabelingReference
{
    /**
     * @param array<array-key, mixed> $data the raw reference, e.g.
     *   `['key' => 'trainedAlgorithmicMedia',
     *     'config' => '/ai-content-labeling/image/x.php']`
     */
    public function __construct(
        public readonly array $data,
        public readonly ResourceLanguage $lang,
    ) {}
}
