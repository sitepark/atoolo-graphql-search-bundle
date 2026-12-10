<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Test\Resolver\Asset;

use Atoolo\GraphQL\Search\Dto\AiLabelingReference;
use Atoolo\GraphQL\Search\Factory\AiLabelingFactory;
use Atoolo\GraphQL\Search\Resolver\Asset\ImageResolver;
use Atoolo\GraphQL\Search\Types\AiLabeling;
use Atoolo\GraphQL\Search\Types\Image;
use Atoolo\GraphQL\Search\Types\ImageSource;
use Atoolo\Resource\ResourceLanguage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(ImageResolver::class)]
class ImageResolverTest extends TestCase
{
    private AiLabelingFactory&MockObject $aiLabelingFactory;

    private ImageResolver $resolver;

    /**
     * @throws Exception
     */
    public function setUp(): void
    {
        $this->aiLabelingFactory = $this->createMock(AiLabelingFactory::class);
        $this->resolver = new ImageResolver($this->aiLabelingFactory);
    }

    public function testGetAsset(): void
    {
        $staticImageSource = new ImageSource('variant', '/static_image', 100, 100);
        $image = $this->createImage($staticImageSource);
        $result = $this->resolver->getStaticImage($image);
        $this->assertEquals(
            $staticImageSource,
            $result,
            'resolver should return the static image source of the image',
        );
    }

    public function testGetAiLabeling(): void
    {
        $reference = new AiLabelingReference(
            [
                'key' => 'trainedAlgorithmicMedia',
                'config' => '/ai-content-labeling/image/generated.php',
            ],
            ResourceLanguage::of('en'),
        );
        $aiLabeling = new AiLabeling('trainedAlgorithmicMedia', 'AI generated', '<p>Text</p>');
        $this->aiLabelingFactory->expects($this->once())
            ->method('create')
            ->with($reference)
            ->willReturn($aiLabeling);

        $this->assertSame(
            $aiLabeling,
            $this->resolver->getAiLabeling($this->createImage(null, $reference)),
        );
    }

    public function testGetAiLabelingWithoutReference(): void
    {
        $this->aiLabelingFactory->expects($this->never())->method('create');

        $this->assertNull($this->resolver->getAiLabeling($this->createImage()));
    }

    private function createImage(
        ?ImageSource $static = null,
        ?AiLabelingReference $aiLabelingReference = null,
    ): Image {
        return new Image(
            'copyright',
            null,
            'caption',
            'description',
            'alternativeText',
            new ImageSource('variant', '/original_image', 100, 100),
            null,
            [],
            $static,
            $aiLabelingReference,
        );
    }
}
