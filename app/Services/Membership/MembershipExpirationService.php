<?php

declare(strict_types=1);

namespace App\Services\Membership;

use App\Enums\MembershipStatusEnum;
use App\Models\MemberMembership;
use Carbon\Carbon;

readonly class MembershipExpirationService
{
    public function processExpirations(): int
    {
        // Mass update logic for better performance. No DB::transaction needed for single table bulk update.
        $affectedRows = MemberMembership::query()
            ->where('status', MembershipStatusEnum::ACTIVE->value)
            ->where('valid_until', '<', Carbon::today())
            ->update(['status' => MembershipStatusEnum::EXPIRED->value]);

        // Persiapan Trigger Event (Jika butuh event per user, harus chunking bukan mass update.
        // Untuk MVP, mass update diutamakan, event dipanggil asinkron via job lain jika perlu).

        return $affectedRows;
    }
}
