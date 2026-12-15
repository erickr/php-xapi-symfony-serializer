<?php

/*
 * This file is part of the xAPI package.
 *
 * (c) Christian Flothmann <christian.flothmann@xabbuh.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Xabbuh\XApi\Serializer\Symfony\Normalizer;

use Xabbuh\XApi\Model\ContextActivities;

/**
 * Normalizes and denormalizes xAPI statement context activities.
 *
 * @author Christian Flothmann <christian.flothmann@xabbuh.de>
 */
final class ContextActivitiesNormalizer extends Normalizer
{
    /**
     * {@inheritdoc}
     */
    public function normalize(mixed $object, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
    {
        if (!$object instanceof ContextActivities) {
            return null;
        }

        $data = array();

        if (null !== $categoryActivities = $object->getCategoryActivities()) {
            $data['category'] = $this->normalizeAttribute($categoryActivities);
        }

        if (null !== $parentActivities = $object->getParentActivities()) {
            $data['parent'] = $this->normalizeAttribute($parentActivities);
        }

        if (null !== $groupingActivities = $object->getGroupingActivities()) {
            $data['grouping'] = $this->normalizeAttribute($groupingActivities);
        }

        if (null !== $otherActivities = $object->getOtherActivities()) {
            $data['other'] = $this->normalizeAttribute($otherActivities);
        }

        if (empty($data)) {
            return new \ArrayObject();
        }

        return $data;
    }

    /**
     * {@inheritdoc}
     */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof ContextActivities;
    }

    /**
     * {@inheritdoc}
     */
    public function denormalize(mixed $data, string $class, ?string $format = null, array $context = []): mixed
    {
        $parentActivities = null;
        $groupingActivities = null;
        $categoryActivities = null;
        $otherActivities = null;

        if (isset($data['parent']) && null !== $data['parent']) {
            $parentActivities = $this->denormalizeData($data['parent'], 'Xabbuh\XApi\Model\Activity[]', $format, $context);
        }

        if (isset($data['grouping']) && null !== $data['grouping']) {
            $groupingActivities = $this->denormalizeData($data['grouping'], 'Xabbuh\XApi\Model\Activity[]', $format, $context);
        }

        if (isset($data['category']) && null !== $data['category']) {
            $categoryActivities = $this->denormalizeData($data['category'], 'Xabbuh\XApi\Model\Activity[]', $format, $context);
        }

        if (isset($data['other']) && null !== $data['other']) {
            $otherActivities = $this->denormalizeData($data['other'], 'Xabbuh\XApi\Model\Activity[]', $format, $context);
        }

        return new ContextActivities($parentActivities, $groupingActivities, $categoryActivities, $otherActivities);
    }

    /**
     * {@inheritdoc}
     */
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return 'Xabbuh\XApi\Model\ContextActivities' === $type;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            \Xabbuh\XApi\Model\ContextActivities::class => true,
        ];
    }
}
