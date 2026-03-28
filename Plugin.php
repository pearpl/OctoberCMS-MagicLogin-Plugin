<?php namespace Pear\MagicLogin;

/**
 * Magic Login Plugin for October CMS
 *
 * @author     Pear Interactive <hello@pear.pl>
 * @link       https://github.com/pearpl/OctoberCMS-MagicLogin-Plugin
 * @license    proprietary
 */

use Auth;
use Event;
use Mail;
use Str;
use Carbon\Carbon;
use RainLab\User\Models\User;
use RainLab\User\Models\Setting as UserSetting;
use Pear\MagicLogin\Models\Settings;
use System\Classes\PluginBase;
use System\Classes\SettingsManager;
use Illuminate\Contracts\Auth\Authenticatable;
use ValidationException;

class Plugin extends PluginBase
{
    public $require = ['RainLab.User'];

    public function pluginDetails()
    {
        return [
            'name'        => 'pear.magiclogin::lang.plugin.name',
            'description' => 'pear.magiclogin::lang.plugin.description',
            'author'      => 'Pear Interactive',
            'icon'        => 'icon-magic',
            'homepage'    => 'https://pear-interactive.com',
        ];
    }

    public function boot()
    {
        $this->forceEmailAsLogin();
        $this->listenBeforeAuthenticate();
        $this->extendUserModel();
    }

    public function registerComponents()
    {
        return [
            \Pear\MagicLogin\Components\MagicAuthentication::class => 'magicAuthentication',
            \Pear\MagicLogin\Components\MagicRegistration::class => 'magicRegistration',
        ];
    }

    public function registerMailTemplates()
    {
        return [
            'pear.magiclogin::mail.magic-link',
        ];
    }

    public function registerSettings()
    {
        return [
            'settings' => [
                'label'       => 'pear.magiclogin::lang.settings.menu_label',
                'description' => 'pear.magiclogin::lang.settings.menu_description',
                'category'    => SettingsManager::CATEGORY_USERS,
                'icon'        => 'icon-magic',
                'class'       => Settings::class,
                'order'       => 520,
                'permissions' => ['pear.magiclogin.manage_settings'],
            ],
        ];
    }

    public function registerPermissions()
    {
        return [
            'pear.magiclogin.manage_settings' => [
                'tab'   => 'pear.magiclogin::lang.plugin.name',
                'label' => 'pear.magiclogin::lang.permissions.manage_settings',
            ],
        ];
    }

    // =========================================================================
    // Boot Helpers
    // =========================================================================

    /**
     * Force login_attribute to email in RainLab.User settings and hide the option
     */
    protected function forceEmailAsLogin()
    {
        if (!Settings::get('force_email_login', true)) {
            return;
        }

        Event::listen('system.settings.extendFormFields', function ($widget) {
            if (!$widget->model instanceof UserSetting) {
                return;
            }

            if ($widget->isNested === false) {
                $widget->model->login_attribute = UserSetting::LOGIN_EMAIL;
                $widget->removeField('login_attribute');
            }
        });
    }

    /**
     * Listen for the rainlab.user.beforeAuthenticate event.
     * If a magic_token is present in POST, validate it and return the User to bypass password.
     */
    protected function listenBeforeAuthenticate()
    {
        Event::listen('rainlab.user.beforeAuthenticate', function ($component, &$input) {
            $token = array_get($input, 'magic_token');
            if (empty($token)) {
                return null; // Let normal flow continue (or block it — see component)
            }

            $user = User::where('pear_magic_token', $token)
                ->where('pear_magic_token_expires_at', '>', Carbon::now())
                ->first();

            if (!$user) {
                throw new ValidationException([
                    'magic_token' => trans('pear.magiclogin::lang.errors.token_invalid'),
                ]);
            }

            // Consume the token (one-time use)
            $user->pear_magic_token = null;
            $user->pear_magic_token_expires_at = null;
            $user->pear_magic_resend_count = 0;
            $user->pear_magic_first_sent_at = null;
            $user->save(['force' => true]);

            return $user;
        });
    }

    /**
     * Extend the RainLab User model to add magic token fields
     */
    protected function extendUserModel()
    {
        User::extend(function ($model) {
            $model->addFillable([
                'pear_magic_token',
                'pear_magic_token_expires_at',
                'pear_magic_resend_count',
                'pear_magic_first_sent_at',
            ]);

            $model->addDateAttribute('pear_magic_token_expires_at');
            $model->addDateAttribute('pear_magic_first_sent_at');
        });
    }

    // =========================================================================
    // Static Helpers (used by components)
    // =========================================================================

    /**
     * Generate a magic token for a user and send the email.
     * Enforces resend limits: 2 free resends, then cooldown.
     */
    public static function sendMagicLink(User $user, string $loginPageUrl): void
    {
        // Check resend limits
        static::enforceResendLimits($user);

        // Generate secure token
        $token = Str::random(64);

        $user->pear_magic_token = $token;
        $tokenLifetime = Settings::get('token_lifetime', 15);
        $user->pear_magic_token_expires_at = Carbon::now()->addMinutes($tokenLifetime);
        $user->pear_magic_resend_count = ($user->pear_magic_resend_count ?? 0) + 1;

        if (!$user->pear_magic_first_sent_at) {
            $user->pear_magic_first_sent_at = Carbon::now();
        }

        $user->save(['force' => true]);

        // Build magic link URL
        $separator = str_contains($loginPageUrl, '?') ? '&' : '?';
        $magicUrl = $loginPageUrl . $separator . 'token=' . $token;

        Mail::send('pear.magiclogin::mail.magic-link', [
            'first_name' => $user->first_name,
            'url' => $magicUrl,
            'minutes' => $tokenLifetime,
        ], function ($message) use ($user) {
            $message->to($user->email, $user->full_name);
        });
    }

    /**
     * Enforce resend limits: N free resends, then cooldown
     */
    protected static function enforceResendLimits(User $user): void
    {
        $freeResends = Settings::get('free_resends', 2);
        $cooldown = Settings::get('resend_cooldown', 15);

        $resendCount = $user->pear_magic_resend_count ?? 0;
        $firstSentAt = $user->pear_magic_first_sent_at;

        // If cooldown period has passed, reset counters
        if ($firstSentAt && Carbon::parse($firstSentAt)->addMinutes($cooldown)->isPast()) {
            $user->pear_magic_resend_count = 0;
            $user->pear_magic_first_sent_at = null;
            $user->save(['force' => true]);
            return;
        }

        // If exceeded free resends, block
        if ($resendCount >= $freeResends) {
            $availableAt = Carbon::parse($firstSentAt)->addMinutes($cooldown);
            $secondsLeft = Carbon::now()->diffInSeconds($availableAt, false);

            if ($secondsLeft > 0) {
                throw new ValidationException([
                    'email' => trans('pear.magiclogin::lang.errors.resend_cooldown', [
                        'minutes' => ceil($secondsLeft / 60),
                    ]),
                ]);
            }

            // Cooldown passed, reset
            $user->pear_magic_resend_count = 0;
            $user->pear_magic_first_sent_at = null;
            $user->save(['force' => true]);
        }
    }
}
