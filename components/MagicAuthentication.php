<?php

namespace Pear\MagicLogin\Components;

use Auth;
use Cms;
use Event;
use Request;
use Redirect;
use Validator;
use Carbon\Carbon;
use RainLab\User\Models\User;
use RainLab\User\Models\Setting;
use RainLab\User\Models\UserLog;
use Cms\Classes\ComponentBase;
use Pear\MagicLogin\Plugin as MagicLoginPlugin;
use ValidationException;

/**
 * MagicAuthentication — passwordless login via magic link
 *
 * Replaces RainLab.User's `authentication` component.
 * Step 1: User enters email → receives magic link.
 * Step 2: User clicks link → auto-logged in via token.
 */
class MagicAuthentication extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name'        => 'pear.magiclogin::lang.components.magic_authentication.name',
            'description' => 'pear.magiclogin::lang.components.magic_authentication.description',
        ];
    }

    public function defineProperties()
    {
        return [
            'rememberMe' => [
                'title'       => 'Remember Me',
                'description' => 'Keep the user logged in after the browser is closed.',
                'type'        => 'checkbox',
                'default'     => true,
            ],
        ];
    }

    /**
     * Component initialization — check for token in URL and auto-login
     */
    public function onRun()
    {
        $token = get('token');

        if ($token) {
            return $this->loginWithToken($token);
        }

        // Pass email to the page for resend functionality
        $this->page['magicLinkEmail'] = get('email', '');
    }

    /**
     * Show email form or success message
     */
    public function showLinkSent(): bool
    {
        return (bool) get('link-sent');
    }

    public function canRegister(): bool
    {
        return Setting::get('allow_registration');
    }

    // =========================================================================
    // AJAX Handlers
    // =========================================================================

    /**
     * onSendMagicLink — Step 1: user submits email, receives magic link
     */
    public function onSendMagicLink()
    {
        \Log::info('MagicLogin: onSendMagicLink called', ['post' => post()]);

        $data = post();

        Validator::make($data, [
            'email' => 'required|email',
        ])->validate();

        $email = strtolower(trim($data['email']));
        $user = User::where('email', $email)
            ->where('is_guest', false)
            ->first();

        if (!$user) {
            // Don't reveal whether an email exists (security)
            return Redirect::to($this->currentPageUrl(['link-sent' => 1, 'email' => $email]));
        }

        if ($user->is_banned) {
            throw new ValidationException([
                'email' => trans('pear.magiclogin::lang.errors.account_banned'),
            ]);
        }

        // Build the current page URL as the login destination
        $loginPageUrl = $this->currentPageUrl();

        try {
            MagicLoginPlugin::sendMagicLink($user, $loginPageUrl);
        } catch (\Throwable $e) {
            \Log::error('MagicLogin: sendMagicLink failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return Redirect::to($this->currentPageUrl(['link-sent' => 1, 'email' => $email]));
    }

    // =========================================================================
    // Internal
    // =========================================================================

    /**
     * Login user with the magic token from URL
     */
    protected function loginWithToken(string $token)
    {
        $user = User::where('pear_magic_token', $token)
            ->where('pear_magic_token_expires_at', '>', Carbon::now())
            ->first();

        if (!$user) {
            // Expired or invalid token — show error on the login form
            $this->page['magicLinkError'] = trans('pear.magiclogin::lang.errors.token_invalid');
            return;
        }

        // Consume token
        $user->pear_magic_token = null;
        $user->pear_magic_token_expires_at = null;
        $user->pear_magic_resend_count = 0;
        $user->pear_magic_first_sent_at = null;
        $user->save(['force' => true]);

        // Login
        $remember = (bool) $this->property('rememberMe', true);
        Auth::login($user, $remember);

        if (Request::hasSession()) {
            Request::session()->regenerate();
        }

        Event::fire('rainlab.user.login', [$user]);

        UserLog::createRecord($user->getKey(), UserLog::TYPE_SELF_LOGIN, [
            'user_full_name' => $user->full_name,
            'is_two_factor'  => false,
        ]);

        // Redirect to intended page or homepage
        if ($redirect = Cms::redirectIntendedFromPost()) {
            return $redirect;
        }

        return Redirect::to('/');
    }

    /**
     * Get the current page URL (clean, without token params)
     */
    protected function currentPageUrl(array $params = []): string
    {
        $url = $this->pageUrl($this->page->baseFileName);

        if ($params) {
            $url .= '?' . http_build_query($params);
        }

        return $url;
    }
}
