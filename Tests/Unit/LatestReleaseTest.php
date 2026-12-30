<?php

declare(strict_types=1);

namespace HookAdminHome\Tests\Unit;

use HookAdminHome\Hook\AdminHook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The version the dashboard gives as the latest one is the highest, whatever order GitHub lists the releases in.
 */
final class LatestReleaseTest extends TestCase
{
    /**
     * @return iterable<string, array{list<string>, ?string}>
     */
    public static function releases(): iterable
    {
        yield 'an older series published after the current one' => [['3.3.7', '3.4.8', '3.4.7', '3.3.6'], '3.4.8'];
        yield 'two digits' => [['3.4.9', '3.4.10'], '3.4.10'];
        yield 'pre-releases' => [['3.5.0-beta2', '3.5.0-rc1', '3.5.0-beta10'], '3.5.0-rc1'];
        yield 'nothing' => [[], null];
    }

    /**
     * @param list<string> $tags
     */
    #[DataProvider('releases')]
    public function testTheHighestVersionIsTheLatest(array $tags, ?string $expected): void
    {
        $releases = array_map(static fn (string $tag): array => ['tag_name' => $tag], $tags);

        self::assertSame($expected, (new \ReflectionMethod(AdminHook::class, 'highestVersion'))->invoke(null, $releases)['tag_name'] ?? null);
    }
}
