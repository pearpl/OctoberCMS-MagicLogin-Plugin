<?php

namespace Pear\MagicLogin\Components;

use Auth;
use Cms;
use Event;
use Str;
use Redirect;
use Validator;
use RainLab\User\Models\User;
use RainLab\User\Models\Setting;
use RainLab\User\Models\UserLog;
use RainLab\User\Helpers\User as UserHelper;
use Cms\Classes\ComponentBase;
use Pear\MagicLogin\Plugin as MagicLoginPlugin;
use ValidationException;

/**
 * MagicRegistration — passwordless registration
 *
 * Replaces RainLab.User's `registration` component.
 * Creates a user without a password and sends a magic link to verify + login.
 */
class MagicRegistration extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name'        => 'pear.magiclogin::lang.components.magic_registration.name',
            'description' => 'pear.magiclogin::lang.components.magic_registration.description',
        ];
    }

    public function defineProperties()
    {
        return [
            'loginPage' => [
                'title'       => 'Login Page',
                'description' => 'CMS page file name used for the magic login link.',
                'type'        => 'dropdown',
                'default'     => 'account-login',
            ],
        ];
    }

    public function getLoginPageOptions()
    {
        return \Cms\Classes\Page::sortBy('baseFileName')->lists('title', 'baseFileName');
    }

    public function canRegister(): bool
    {
        return Setting::get('allow_registration');
    }

    /**
     * onRegister — create user with random password, then send magic link
     */
    public function onRegister()
    {
        \Log::info('MagicLogin: onRegister called', ['post' => post()]);

        if (!$this->canRegister()) {
            throw new \NotFoundException;
        }

        $input = post();

        Validator::make($input, [
            'first_name' => 'required|string|max:255',
            'last_name'  => 'nullable|string|max:255',
            'email'      => 'required|email|max:255|unique:users',
        ], [
            'email.unique' => trans('pear.magiclogin::lang.errors.email_taken'),
        ])->validate();

        /**
         * @event rainlab.user.beforeRegister
         */
        if ($event = $this->fireSystemEvent('rainlab.user.beforeRegister', [&$input])) {
            $user = $event;
        } else {
            try {
                $user = $this->createNewUser($input);
                \Log::info('MagicLogin: User created', ['user_id' => $user->id, 'email' => $user->email]);
            } catch (\Exception $e) {
                \Log::error('MagicLogin: User creation failed', ['error' => $e->getMessage()]);
                throw $e;
            }
        }

        UserLog::createRecord($user->getKey(), UserLog::TYPE_NEW_USER, [
            'user_full_name' => $user->full_name,
        ]);

        /**
         * @event rainlab.user.register
         */
        if ($event = $this->fireSystemEvent('rainlab.user.register', [$user])) {
            return $event;
        }

        // Send magic link so user can verify and login
        $loginPageUrl = $this->pageUrl($this->property('loginPage', 'account-login'));

        if (empty($loginPageUrl)) {
            $loginPageUrl = url('/account/login');
        }

        try {
            MagicLoginPlugin::sendMagicLink($user, $loginPageUrl);
        } catch (\Throwable $e) {
            \Log::error('MagicLogin: sendMagicLink failed during registration', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        $email = strtolower(trim($input['email']));
        $redirectUrl = $loginPageUrl . '?' . http_build_query(['link-sent' => 1, 'email' => $email]);

        return Redirect::to($redirectUrl);
    }

    /**
     * Create user with a random password (password exists in DB but user never sees it)
     */
    protected function createNewUser(array $input): User
    {
        $randomPassword = Str::random(32);

        $user = User::create([
            'first_name'            => $input['first_name'],
            'last_name'             => $input['last_name'] ?? null,
            'email'                 => $input['email'],
            'password'              => $randomPassword,
            'password_confirmation' => $randomPassword,
        ]);

        return $user;
    }
}
