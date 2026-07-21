<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TransactionPolicy
{
    /**
     * Determine whether the user can view the transaction.
     */
    public function view(User $user, Transaction $transaction): Response
    {
        if ($user->member && $user->member->id === $transaction->member_id) {
            return Response::allow();
        }

        // Return a generic deny. The controller can handle this by throwing a 404 to hide existence.
        return Response::denyAsNotFound('Invoice tidak ditemukan atau Anda tidak memiliki akses.');
    }
}
