<?php

declare(strict_types=1);

namespace WonderWp\Component\HttpFoundation\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\HttpFoundation\Result;

final class ResultTest extends TestCase
{
    public function testGetDataWithNoKeyShouldReturnAllValues(): void
    {
        $expected = ['msg' => 'test msg'];
        $result = new Result(200, $expected);
        $this->assertSame($expected, $result->getData());
    }

    public function testGetDataWithKeyShouldReturnAssociatedValue(): void
    {
        $data = ['msg' => 'test msg'];
        $result = new Result(200, $data);
        $this->assertSame('test msg', $result->getData('msg'));
    }

    public function testGetDataWithZeroKeyShouldReturnAssociatedValue(): void
    {
        $data = ['0' => 'zeroth value', 'other' => 'other value'];
        $result = new Result(200, $data);
        $this->assertSame('zeroth value', $result->getData('0'));
        $this->assertSame('zeroth value', $result->getData(0));
    }

    public function testCastEscapesHtml(): void
    {
        $result = new Result(200, ['m' => '<img src=x>']);
        $json = (string) $result;

        $this->assertStringNotContainsString('<img', $json);
        $this->assertStringContainsString('\\u003Cimg', $json);
    }

    public function testCastSurvivesInvalidUtf8(): void
    {
        $result = new Result(200, ['m' => "caf\xE9"]);
        $json = (string) $result;

        $this->assertNotSame('', $json);
        $decoded = json_decode($json, true);
        $this->assertIsArray($decoded);
    }

    public function testToArraySurvivesInvalidUtf8(): void
    {
        $result = new Result(200, ['m' => "caf\xE9"]);

        $this->assertIsArray($result->toArray());
    }
}
