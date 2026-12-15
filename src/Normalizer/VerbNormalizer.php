<?php

namespace Xabbuh\XApi\Serializer\Symfony\Normalizer;

use Xabbuh\XApi\Model\IRI;
use Xabbuh\XApi\Model\Verb;

/**
 * Denormalizes PHP arrays to {@link Verb} objects.
 *
 * @author Christian Flothmann <christian.flothmann@xabbuh.de>
 */
final class VerbNormalizer extends Normalizer
{
    /**
     * {@inheritdoc}
     */
    public function normalize(mixed $object, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
    {
        if (!$object instanceof Verb) {
            return null;
        }

        $data = array(
            'id' => $object->getId()->getValue(),
        );

        if (null !== $display = $object->getDisplay()) {
            $data['display'] = $this->normalizeAttribute($display, $format, $context);
        }

        return $data;
    }

    /**
     * {@inheritdoc}
     */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof Verb;
    }

    /**
     * {@inheritdoc}
     */
    public function denormalize(mixed $data, string $class, ?string $format = null, array $context = []): mixed
    {
        $id = IRI::fromString($data['id']);
        $display = null;

        if (isset($data['display'])) {
            $display = $this->denormalizeData($data['display'], 'Xabbuh\XApi\Model\LanguageMap', $format, $context);
        }

        return new Verb($id, $display);
    }

    /**
     * {@inheritdoc}
     */
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return 'Xabbuh\XApi\Model\Verb' === $type;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            \Xabbuh\XApi\Model\Verb::class => true,
        ];
    }
}
