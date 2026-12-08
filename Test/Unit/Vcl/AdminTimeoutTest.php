<?php

namespace Fastly\Cdn\Test\Unit\Vcl;

use PHPUnit\Framework\TestCase;

class AdminTimeoutTest extends TestCase
{
    public function testAdminClassificationPrecedesStorefrontCheckoutPass(): void
    {
        $path = dirname(__DIR__, 3) . '/etc/vcl_snippets/recv.vcl';
        $source = file_get_contents($path);
        self::assertIsString($source, 'Unable to read ' . $path);

        $adminCondition = self::whitespaceTolerant('req.url ~ "^/(index\.php/)?####ADMIN_PATH####/"');
        $checkoutCondition = self::whitespaceTolerant(
            '!req.http.x-long-cache && req.url ~ "/(checkout|customer/section/load)"'
        );

        self::assertSame(1, preg_match(
            '@if\s*\(\s*' . $adminCondition . '\s*\)\s*\{([^}]*)\}@s',
            $source,
            $adminBranch,
            PREG_OFFSET_CAPTURE
        ), 'Admin path condition not found in recv.vcl.');
        self::assertSame(1, preg_match(
            '@' . $checkoutCondition . '@',
            $source,
            $checkoutMatch,
            PREG_OFFSET_CAPTURE
        ), 'Storefront checkout pass condition not found in recv.vcl.');
        self::assertLessThan(
            $checkoutMatch[0][1],
            $adminBranch[0][1],
            'Admin classification must precede the storefront checkout pass condition.'
        );
        self::assertMatchesRegularExpression('@set\s+req\.http\.x-pass\s*=\s*"1"\s*;@', $adminBranch[1][0]);
        self::assertMatchesRegularExpression(
            '@set\s+req\.http\.magento-admin-path\s*=\s*"1"\s*;@',
            $adminBranch[1][0]
        );
    }

    private static function whitespaceTolerant(string $condition): string
    {
        $tokens = preg_split('/\s+/', trim($condition));

        return implode('\s*', array_map(function (string $token): string {
            return preg_quote($token, '@');
        }, $tokens));
    }
}
