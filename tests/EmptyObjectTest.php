<?php

/*
 * This file is part of the xAPI package.
 *
 * (c) Christian Flothmann <christian.flothmann@xabbuh.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Xabbuh\XApi\Serializer\Symfony\Tests;

use PHPUnit\Framework\TestCase;
use Xabbuh\XApi\Model\Context;
use Xabbuh\XApi\Model\ContextActivities;
use Xabbuh\XApi\Model\Definition;
use Xabbuh\XApi\Model\Extensions;
use Xabbuh\XApi\Model\Result;
use Xabbuh\XApi\Serializer\Symfony\Serializer;

/**
 * Empty models must be encoded as JSON objects ({}), never as JSON arrays ([]).
 */
class EmptyObjectTest extends TestCase
{
    public static function emptyModelProvider(): array
    {
        return [
            'context' => [new Context(), '{}'],
            'context activities' => [new ContextActivities(), '{}'],
            'definition' => [new Definition(), '{}'],
            'extensions' => [new Extensions(), '{}'],
            'result' => [new Result(), '{}'],
            'nested extensions' => [new Result(null, null, null, null, null, new Extensions()), '{"extensions":{}}'],
        ];
    }

    /**
     * @dataProvider emptyModelProvider
     */
    public function testEmptyModelsAreSerializedAsJsonObjects($model, string $expectedJson)
    {
        $this->assertSame($expectedJson, Serializer::createSerializer()->serialize($model, 'json'));
    }
}
