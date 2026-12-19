<?php

use App\Models\TryoutPackageModel;
use App\Models\UserModel;
use App\Models\VoucherModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DashboardAndBillingTest extends CIUnitTestCase
{
    public function testVoucherEvaluationAndSelfReferralGuard(): void
    {
        $model = new VoucherModel();

        $voucher = [
            'code'             => 'PROMO20',
            'is_active'        => 1,
            'discount_type'    => 'percent',
            'discount_value'   => 20,
            'max_discount'     => 10000,
            'max_uses'         => 10,
            'used_count'       => 2,
            'referrer_user_id' => 9,
        ];

        $evalOk = $model->evaluateForPrice($voucher, 49000, 15);
        $this->assertTrue($evalOk['valid']);
        $this->assertSame(9800, $evalOk['discount_amount']);
        $this->assertSame(39200, $evalOk['final_price']);

        $evalSelf = $model->evaluateForPrice($voucher, 49000, 9);
        $this->assertFalse($evalSelf['valid']);

        $fixedHuge = [
            'code'           => 'HUGE',
            'is_active'      => 1,
            'discount_type'  => 'fixed',
            'discount_value' => 100000,
        ];
        $evalMin = $model->evaluateForPrice($fixedHuge, 49000, 15);
        $this->assertTrue($evalMin['valid']);
        $this->assertSame(48000, $evalMin['discount_amount']);
        $this->assertSame(1000, $evalMin['final_price']);
    }

    public function testUserPremiumExpiryEvaluation(): void
    {
        $model = new UserModel();

        $this->assertTrue($model->isUserPremium(['role' => 'peserta', 'is_premium' => 1, 'premium_until' => null]));
        $this->assertTrue($model->isUserPremium([
            'role'          => 'peserta',
            'is_premium'    => 1,
            'premium_until' => date('Y-m-d H:i:s', time() + 86400),
        ]));
        $this->assertFalse($model->isUserPremium([
            'role'          => 'peserta',
            'is_premium'    => 1,
            'premium_until' => date('Y-m-d H:i:s', time() - 3600),
        ]));
        $this->assertTrue($model->isUserPremium(['role' => 'admin', 'is_premium' => 0, 'premium_until' => null]));

        $this->assertNull($model->computeExtendedPremiumUntil(['premium_until' => date('Y-m-d H:i:s', time() + 86400)], null));
        $extended = $model->computeExtendedPremiumUntil(['premium_until' => null], 30);
        $this->assertNotNull($extended);
    }

    public function testPackageScheduleStateDetection(): void
    {
        $model = new TryoutPackageModel();
        $tz    = new \DateTimeZone('Asia/Jakarta');
        $now   = new \DateTimeImmutable('now', $tz);

        $upcoming = $model->getScheduleState([
            'starts_at' => $now->modify('+2 hours')->format('Y-m-d H:i:s'),
            'ends_at'   => $now->modify('+5 hours')->format('Y-m-d H:i:s'),
        ]);
        $this->assertSame('upcoming', $upcoming['status']);

        $ended = $model->getScheduleState([
            'starts_at' => $now->modify('-5 hours')->format('Y-m-d H:i:s'),
            'ends_at'   => $now->modify('-1 hour')->format('Y-m-d H:i:s'),
        ]);
        $this->assertSame('ended', $ended['status']);

        $open = $model->getScheduleState([
            'starts_at' => $now->modify('-1 hour')->format('Y-m-d H:i:s'),
            'ends_at'   => $now->modify('+2 hours')->format('Y-m-d H:i:s'),
        ]);
        $this->assertSame('open', $open['status']);
    }
}
