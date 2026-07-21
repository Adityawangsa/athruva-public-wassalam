<?php
declare(strict_types=1);
namespace App\Enums;

enum ActivityTypeEnum: string
{
    case MEMBERSHIP_ACTIVATED = 'membership_activated';
    case MEMBERSHIP_UPGRADE = 'membership_upgrade';
    case PAYMENT_UPLOADED = 'payment_uploaded';
    case REFERRAL_SUCCESS = 'referral_success';
    case DAILY_LOGIN_REWARD = 'daily_login_reward';
    case REWARD_REDEMPTION = 'reward_redemption';
    case QUIZ_COMPLETED = 'quiz_completed';
}
