<?php

return [
    'plugin' => [
        'name' => 'Magic Login',
        'description' => 'Passwordless authentication for RainLab.User via magic links sent to email.',
    ],
    'components' => [
        'magic_authentication' => [
            'name' => 'Magic Authentication',
            'description' => 'Passwordless login form — sends a magic link to the user\'s email.',
        ],
        'magic_registration' => [
            'name' => 'Magic Registration',
            'description' => 'Passwordless registration form — creates account and sends a magic link.',
        ],
    ],
    'auth' => [
        'form_title' => 'Sign in to your account',
        'form_description' => 'Enter your email address and we\'ll send you a login link.',
        'email_label' => 'Email address',
        'send_link_button' => 'Send login link',
        'link_sent_title' => 'Check your email',
        'link_sent_description' => 'If an account exists for this email address, we\'ve sent a login link. Please check your inbox (and spam folder). The link expires in 15 minutes.',
        'resend_link' => 'Resend login link',
        'new_user' => 'New user?',
        'create_account' => 'Create a new account',
    ],
    'registration' => [
        'title' => 'Create an account',
        'description' => 'Enter your details below. We\'ll send a login link to your email.',
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'email' => 'Email address',
        'submit' => 'Create account',
        'already_have_account' => 'Already have an account?',
        'sign_in' => 'Sign in',
        'disabled' => 'Registration is currently disabled.',
    ],
    'errors' => [
        'token_invalid' => 'This login link is invalid or has expired. Please request a new one.',
        'account_banned' => 'This account has been suspended.',
        'resend_cooldown' => 'Too many requests. Please try again in :minutes minute(s).',
        'email_taken' => 'This email address is not available.',
    ],
    'settings' => [
        'menu_label' => 'Magic Login',
        'menu_description' => 'Configure passwordless authentication settings.',
        'tab_token' => 'Token',
        'tab_general' => 'General',
        'token_lifetime' => 'Token Lifetime (minutes)',
        'token_lifetime_comment' => 'How long the magic login link stays valid after being sent.',
        'free_resends' => 'Free Resends',
        'free_resends_comment' => 'How many times a user can request a new link before the cooldown kicks in.',
        'resend_cooldown' => 'Resend Cooldown (minutes)',
        'resend_cooldown_comment' => 'How long the user must wait after exhausting free resends.',
        'force_email_login' => 'Force Email as Login',
        'force_email_login_comment' => 'Lock RainLab.User login attribute to email and hide the option from backend settings.',
    ],
    'permissions' => [
        'manage_settings' => 'Manage Magic Login settings',
    ],
];
