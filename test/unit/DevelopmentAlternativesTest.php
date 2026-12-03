<?php

declare(strict_types=1);

namespace Horde\Version\Test;

use Horde\Version\DevelopmentAlternatives;
use Horde\Version\InvalidVersionException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DevelopmentAlternatives::class)]
class DevelopmentAlternativesTest extends TestCase
{
    #[DataProvider('constraints')]
    public function testRewrite(string $input, ?string $branch, string $expected): void
    {
        $editor = new DevelopmentAlternatives();
        self::assertSame($expected, $editor->rewrite($input, $branch));
        self::assertSame($expected, $editor->rewrite($expected, $branch));
    }

    public static function constraints(): array
    {
        return [
            ['^5.2 || dev-FRAMEWORK_6_1', null, '^5.2'],
            ['^5.2', 'FRAMEWORK_6_1', '^5.2 || dev-FRAMEWORK_6_1'],
            ['>=5.2 <6 || 6.x-dev', null, '>=5.2 <6'],
            ['~5.2 | dev-old as 5.3.x-dev', 'FRAMEWORK_6_1', '~5.2 || dev-FRAMEWORK_6_1'],
            ['dev-main', 'FRAMEWORK_6_1', 'dev-FRAMEWORK_6_1'],
            ['^5.2@beta || ^6.0', null, '^5.2@beta || ^6.0'],
        ];
    }

    #[DataProvider('unsupported')]
    public function testRejectsUnsafeRewrite(string $input): void
    {
        $this->expectException(InvalidVersionException::class);
        (new DevelopmentAlternatives())->rewrite($input);
    }

    public static function unsupported(): array
    {
        return [['dev-main'], ['^5.2@dev'], ['^5.2 ||'], ['(^5.2 || dev-main)'], ['>=5.2,!=5.3-dev']];
    }
}
