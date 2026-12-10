<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Resolver\Asset;

use Atoolo\GraphQL\Search\Factory\AiLabelingFactory;
use Atoolo\GraphQL\Search\Resolver\Resolver;
use Atoolo\GraphQL\Search\Types\AiLabeling;
use Atoolo\GraphQL\Search\Types\Image;
use Atoolo\GraphQL\Search\Types\ImageSource;

class ImageResolver implements Resolver
{
    public function __construct(
        private readonly AiLabelingFactory $aiLabelingFactory,
    ) {}

    public function getStaticImage(
        Image $image,
    ): ?ImageSource {
        return $image->static;
    }

    /**
     * The labeling is loaded from a config, so only if it is queried.
     */
    public function getAiLabeling(
        Image $image,
    ): ?AiLabeling {
        if ($image->aiLabelingReference === null) {
            return null;
        }
        return $this->aiLabelingFactory->create($image->aiLabelingReference);
    }
}
