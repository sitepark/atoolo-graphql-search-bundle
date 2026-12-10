<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Factory;

use Atoolo\GraphQL\Search\Types\AiLabeling;
use Atoolo\Resource\Loader\ConfigLoader;
use Atoolo\Resource\ResourceLanguage;

/**
 * Creates the AI content labeling of an image from the reference the CMS
 * aggregates into the image data:
 *
 * ```
 * 'aiContentLabeling' => [
 *     'key' => 'trainedAlgorithmicMedia',
 *     'config' => '/ai-content-labeling/image/x.php',
 * ]
 * ```
 *
 * Title and text are not aggregated, they are loaded from the referenced
 * config (`title`, `text` as HTML string or `html.richText` array), so that
 * a change of the notice needs no regeneration of the pages.
 */
class AiLabelingFactory
{
    private const CONFIG_PREFIX = '/ai-content-labeling/';

    public function __construct(
        private readonly ConfigLoader $configLoader,
    ) {}

    /**
     * @return ?AiLabeling null if the reference is incomplete or does not
     *   point to an AI content labeling config, the config does not exist
     *   (e.g. unpublished) or has no title or no visible text
     */
    public function create(mixed $reference, ResourceLanguage $lang): ?AiLabeling
    {
        if (!is_array($reference)) {
            return null;
        }
        $path = $reference['config'] ?? null;
        if (!is_string($path) || !self::isLabelingConfig($path)) {
            return null;
        }
        $config = $this->configLoader->load($path, $lang);
        if ($config === null) {
            return null;
        }

        $key = $reference['key'] ?? null;
        if (!is_string($key) || $key === '') {
            $key = $config['key'] ?? null;
        }
        $title = $config['title'] ?? null;
        if (
            !is_string($key) || $key === ''
            || !is_string($title) || trim($title) === ''
        ) {
            return null;
        }

        $text = $config['text'] ?? null;
        if (is_array($text)) {
            $text = $text['text'] ?? null;
        }
        if (!is_string($text) || !self::hasVisibleContent($text)) {
            return null;
        }

        return new AiLabeling($key, $title, $text);
    }

    /**
     * Only the labeling configs may be loaded: depending on the layout of
     * the channel the config dir is the document root.
     */
    private static function isLabelingConfig(string $path): bool
    {
        return str_starts_with($path, self::CONFIG_PREFIX)
            && str_ends_with($path, '.php')
            && !str_contains($path, '/../');
    }

    private static function hasVisibleContent(string $html): bool
    {
        $content = html_entity_decode(
            strip_tags($html),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        );
        return preg_match('/[^\s\x{00A0}]/u', $content) === 1;
    }
}
