# Magic Login Plugin

Passwordless authentication for **RainLab.User** in October CMS. Replaces password-based login with one-click **magic links** sent to the user's email.

## Requirements

- October CMS v3+
- [RainLab.User](https://octobercms.com/plugin/rainlab-user)

## How It Works

### Login Flow

1. User enters their email on the login page.
2. Plugin generates a unique one-time token, stores it in the database with an expiration time, and sends an email with a magic link.
3. User clicks the link → token is validated → user is logged in automatically.
4. Token is consumed immediately (one-time use).

### Registration Flow

1. User fills in first name, last name, and email (no password field).
2. Account is created with a random password (never shown to the user).
3. A magic link is sent so the user can verify and log in.

### Rate Limiting

- Users can request a new link up to **N times** (default: 2) in quick succession.
- After that, a cooldown period kicks in (default: 15 minutes).
- Counters reset after the cooldown expires.

## Installation

```bash
php artisan plugin:install Pear.MagicLogin
```

Or manually copy the plugin to `plugins/pear/magiclogin/` and run:

```bash
php artisan october:migrate
```

## Configuration

Go to **Settings → Users → Magic Login** in the backend panel.

| Setting | Default | Description |
|---------|---------|-------------|
| Token Lifetime | 15 min | How long a magic link is valid after being sent |
| Free Resends | 2 | Number of times a user can request a new link before cooldown |
| Resend Cooldown | 15 min | Waiting period after free resends are exhausted |
| Force Email Login | On | Locks RainLab.User login to email and hides the option in backend |

## Components

### `[magicAuthentication]`

Replaces the default `[authentication]` component. Renders a login form that only asks for an email address.

**Properties:**

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `rememberMe` | checkbox | `true` | Keep the user logged in after browser close |

**Usage in CMS page:**

```ini
title = "Login"
url = "/account/login"

[magicAuthentication]
rememberMe = 1
==
{% component 'magicAuthentication' %}
```

### `[magicRegistration]`

Replaces the default `[registration]` component. Renders a registration form without a password field.

**Usage in CMS page:**

```ini
title = "Register"
url = "/account/register"

[magicRegistration]
==
{% component 'magicRegistration' %}
```

## Database Changes

Adds 4 columns to the existing `users` table (prefixed with `pear_` to avoid conflicts):

| Column | Type | Description |
|--------|------|-------------|
| `pear_magic_token` | `string(64)` | Current magic token (indexed) |
| `pear_magic_token_expires_at` | `timestamp` | Token expiration time |
| `pear_magic_resend_count` | `tinyint` | Number of resends in current window |
| `pear_magic_first_sent_at` | `timestamp` | Start of the current resend window |

## Events

The plugin hooks into existing RainLab.User events — no custom events are introduced:

- **`rainlab.user.beforeAuthenticate`** — Intercepts login when a `magic_token` is present in the request. Returns the `User` model to bypass password validation.
- **`rainlab.user.beforeRegister`** — Standard registration event, can be used by other plugins.
- **`rainlab.user.register`** / **`rainlab.user.login`** — Fired after successful registration/login as usual.

## Mail Template

The plugin registers one mail template: `pear.magiclogin::mail.magic-link`

It can be customized in **Settings → Mail → Mail Templates** in the backend.

## Security Notes

- Tokens are 64-character cryptographically random strings (`Str::random(64)`).
- Tokens are one-time use — consumed immediately upon login.
- Tokens expire after a configurable time (default 15 minutes).
- Email enumeration is prevented: the "link sent" confirmation is shown regardless of whether the email exists.
- Banned users are rejected with an explicit error.
- All columns are prefixed with `pear_` to avoid conflicts with other plugins.

## Changelog

### 1.0.2

- Component default partials are now CSS-framework agnostic (marketplace guideline 5.8).

### 1.0.1

- Fixed composer dependency: support RainLab.User v2 and v3.

### 1.0.0

- Initialize plugin.
- Passwordless login via magic link (MagicAuthentication component).
- Passwordless registration (MagicRegistration component).
- Configurable token lifetime, resend limits, and cooldown.
- Admin settings panel (Settings → Users → Magic Login).
- Force email as login attribute.
- Mail template for magic link emails.
- EN + PL translations.

## License

Proprietary — Pear Interactive.
