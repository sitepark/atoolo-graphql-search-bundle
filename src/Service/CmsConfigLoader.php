<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Service;

use Atoolo\Resource\ResourceChannel;
use Atoolo\Resource\ResourceLanguage;
use Atoolo\Resource\Service\LangPathService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Service\ResetInterface;
use Throwable;

/**
 * Loads configurations the CMS publishes as PHP files (`return [...]`) below
 * the config directory of the resource channel.
 *
 * For a language other than the default the translated version
 * `<url>.translations/<locale>.php` is preferred, as for resources. Results
 * are cached per url and language until the service is reset.
 */
class CmsConfigLoader implements ResetInterface
{
    /** @var array<string, ?array<array-key, mixed>> */
    private array $cache = [];

    public function __construct(
        private readonly ResourceChannel $resourceChannel,
        private readonly LangPathService $langPathService,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @param string $url url of the config as written by the CMS, relative
     *   to the config directory, e.g. `/ai-content-labeling/image/x.php`
     * @return ?array<array-key, mixed> null if the config does not exist,
     *   lies outside the config directory or does not return an array
     */
    public function load(string $url, ResourceLanguage $lang): ?array
    {
        $locale = $this->langPathService->langToLocale($lang);
        $cacheKey = $url . '|' . $locale;
        if (!array_key_exists($cacheKey, $this->cache)) {
            $this->cache[$cacheKey] = $this->loadUncached($url, $locale);
        }
        return $this->cache[$cacheKey];
    }

    public function reset(): void
    {
        $this->cache = [];
    }

    /**
     * @return ?array<array-key, mixed>
     */
    private function loadUncached(string $url, string $locale): ?array
    {
        $file = $this->locate($url, $locale);
        if ($file === null) {
            $this->logger->warning(
                'cms config not found',
                ['url' => $url, 'configDir' => $this->resourceChannel->configDir],
            );
            return null;
        }

        $saveErrorReporting = error_reporting();
        try {
            error_reporting(E_ERROR | E_PARSE);
            ob_start();
            $data = (static fn(string $file): mixed => require $file)($file);
        } catch (Throwable $e) {
            $this->logger->warning(
                'cms config cannot be loaded',
                ['file' => $file, 'exception' => $e],
            );
            return null;
        } finally {
            ob_end_clean();
            error_reporting($saveErrorReporting);
        }

        if (!is_array($data)) {
            $this->logger->warning(
                'cms config does not return an array',
                ['file' => $file],
            );
            return null;
        }
        return $data;
    }

    private function locate(string $url, string $locale): ?string
    {
        $configDir = $this->resourceChannel->configDir;
        if ($configDir === '' || $url === '' || str_contains($url, "\0")) {
            return null;
        }
        $baseDir = realpath($configDir);
        if ($baseDir === false) {
            return null;
        }
        $path = $baseDir . '/' . ltrim($url, '/');
        $candidates = $locale !== ''
            ? [$path . '.translations/' . $locale . '.php', $path]
            : [$path];
        foreach ($candidates as $candidate) {
            $file = realpath($candidate);
            if (
                $file !== false
                && is_file($file)
                && str_starts_with($file, $baseDir . '/')
            ) {
                return $file;
            }
        }
        return null;
    }
}
