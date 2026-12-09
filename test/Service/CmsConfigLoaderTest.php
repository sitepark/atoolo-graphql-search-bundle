<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Test\Service;

use Atoolo\GraphQL\Search\Service\CmsConfigLoader;
use Atoolo\Resource\ResourceChannel;
use Atoolo\Resource\ResourceLanguage;
use Atoolo\Resource\Service\LangPathService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(CmsConfigLoader::class)]
class CmsConfigLoaderTest extends TestCase
{
    private const string BASE_DIR = __DIR__ . '/../resources/Service/CmsConfigLoaderTest';

    private const string AI_CONFIG = '/ai-content-labeling/image/generated.php';

    private LoggerInterface&MockObject $logger;

    public function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testLoad(): void
    {
        $config = $this->createLoader()->load(self::AI_CONFIG, ResourceLanguage::default());

        $this->assertEquals('KI-generiert', $config['title'] ?? null);
    }

    public function testLoadWithoutLeadingSlash(): void
    {
        $config = $this->createLoader()->load(
            ltrim(self::AI_CONFIG, '/'),
            ResourceLanguage::default(),
        );

        $this->assertEquals('KI-generiert', $config['title'] ?? null);
    }

    public function testLoadTranslation(): void
    {
        $config = $this->createLoader()->load(self::AI_CONFIG, ResourceLanguage::of('en'));

        $this->assertEquals('AI generated', $config['title'] ?? null);
    }

    public function testLoadSourceIfTranslationIsMissing(): void
    {
        $config = $this->createLoader(['en_US', 'fr_FR'])
            ->load(self::AI_CONFIG, ResourceLanguage::of('fr'));

        $this->assertEquals('KI-generiert', $config['title'] ?? null);
    }

    public function testLoadSourceForUnknownLanguage(): void
    {
        $config = $this->createLoader()->load(self::AI_CONFIG, ResourceLanguage::of('it'));

        $this->assertEquals('KI-generiert', $config['title'] ?? null);
    }

    public function testCachePerLanguage(): void
    {
        $loader = $this->createLoader();

        $source = $loader->load(self::AI_CONFIG, ResourceLanguage::default());
        $translated = $loader->load(self::AI_CONFIG, ResourceLanguage::of('en'));

        $this->assertEquals(
            ['KI-generiert', 'AI generated'],
            [$source['title'] ?? null, $translated['title'] ?? null],
        );
    }

    public function testMissingConfigIsCachedUntilReset(): void
    {
        $configDir = sys_get_temp_dir() . '/' . uniqid('cms-config-loader-', true);
        mkdir($configDir);
        try {
            $loader = $this->createLoader([], $configDir);
            $this->assertNull($loader->load('/late.php', ResourceLanguage::default()));

            file_put_contents($configDir . '/late.php', '<?php return ["title" => "late"];');
            $this->assertNull(
                $loader->load('/late.php', ResourceLanguage::default()),
                'cached result expected',
            );

            $loader->reset();
            $this->assertEquals(
                ['title' => 'late'],
                $loader->load('/late.php', ResourceLanguage::default()),
            );
        } finally {
            @unlink($configDir . '/late.php');
            @rmdir($configDir);
        }
    }

    public function testMissingConfig(): void
    {
        $this->logger->expects($this->once())
            ->method('warning')
            ->with('cms config not found');

        $this->assertNull(
            $this->createLoader()->load('/missing.php', ResourceLanguage::default()),
        );
    }

    public function testConfigOutsideOfConfigDir(): void
    {
        $this->assertNull(
            $this->createLoader()->load('/../outside.php', ResourceLanguage::default()),
        );
    }

    public function testDirectory(): void
    {
        $this->assertNull(
            $this->createLoader()->load('/ai-content-labeling', ResourceLanguage::default()),
        );
    }

    public function testEmptyUrl(): void
    {
        $this->assertNull(
            $this->createLoader()->load('', ResourceLanguage::default()),
        );
    }

    public function testNulByte(): void
    {
        $this->assertNull(
            $this->createLoader()->load(self::AI_CONFIG . "\0", ResourceLanguage::default()),
        );
    }

    public function testNoConfigDir(): void
    {
        $this->assertNull(
            $this->createLoader([], '')->load(self::AI_CONFIG, ResourceLanguage::default()),
        );
    }

    public function testMissingConfigDir(): void
    {
        $this->assertNull(
            $this->createLoader([], self::BASE_DIR . '/missing')
                ->load(self::AI_CONFIG, ResourceLanguage::default()),
        );
    }

    public function testConfigReturnsNoArray(): void
    {
        $this->logger->expects($this->once())
            ->method('warning')
            ->with('cms config does not return an array');

        $this->assertNull(
            $this->createLoader()->load('/no-array.php', ResourceLanguage::default()),
        );
    }

    public function testConfigThrows(): void
    {
        $this->logger->expects($this->once())
            ->method('warning')
            ->with('cms config cannot be loaded');

        $this->assertNull(
            $this->createLoader()->load('/throws.php', ResourceLanguage::default()),
        );
    }

    /**
     * @param string[] $translationLocales
     */
    private function createLoader(
        array $translationLocales = ['en_US'],
        ?string $configDir = null,
    ): CmsConfigLoader {
        $resourceChannel = ResourceChannel::create([
            'locale' => 'de_DE',
            'baseDir' => self::BASE_DIR,
            'configDir' => $configDir ?? self::BASE_DIR . '/configs',
            'translationLocales' => $translationLocales,
        ]);
        return new CmsConfigLoader(
            $resourceChannel,
            new LangPathService($resourceChannel),
            $this->logger,
        );
    }
}
