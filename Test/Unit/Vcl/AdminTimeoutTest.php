<?php

namespace Fastly\Cdn\Test\Unit\Vcl;

use PHPUnit\Framework\TestCase;

class AdminTimeoutTest extends TestCase
{
    public function testAdminClassificationPrecedesStorefrontCheckoutPass(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/etc/vcl_snippets/recv.vcl');
        $adminCondition = 'req.url ~ "^/(index\.php/)?####ADMIN_PATH####/"';
        $checkoutCondition = '!req.http.x-long-cache && req.url ~ "/(checkout|customer/section/load)"';

        self::assertSame(1, preg_match(
            '~if\s*\(\s*' . preg_quote($adminCondition, '~') . '\s*\)\s*\{([^}]*)\}~s',
            $source,
            $adminBranch,
            PREG_OFFSET_CAPTURE
        ));
        $checkoutPosition = strpos($source, $checkoutCondition);
        self::assertNotFalse($checkoutPosition);
        self::assertLessThan(
            $checkoutPosition,
            $adminBranch[0][1],
            'Admin classification must precede the storefront checkout pass condition.'
        );
        self::assertStringContainsString('set req.http.x-pass = "1";', $adminBranch[1][0]);
        self::assertStringContainsString('set req.http.magento-admin-path = "1";', $adminBranch[1][0]);
    }
}
