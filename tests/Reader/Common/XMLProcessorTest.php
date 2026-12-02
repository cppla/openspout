<?php

declare(strict_types=1);

namespace OpenSpout\Reader\Common;

use OpenSpout\Reader\Wrapper\XMLReader;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class XMLProcessorTest extends TestCase
{
    public function testReadUntilStoppedDistinguishesCallbackFromEndOfInput(): void
    {
        $reader = XMLReader::fromString('<rows><row/></rows>');
        $processor = new XMLProcessor($reader);
        $processor->registerCallback('row', XMLProcessor::NODE_TYPE_START, [$this, 'onRow']);

        self::assertTrue($processor->readUntilStopped());
        self::assertFalse($processor->readUntilStopped());
        $reader->close();
    }

    public function onRow(XMLReader $reader): int
    {
        self::assertSame('row', $reader->name);

        return XMLProcessor::PROCESSING_STOP;
    }
}
