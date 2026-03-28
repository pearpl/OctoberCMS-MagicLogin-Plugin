<?php

return [
    'plugin' => [
        'name' => 'Magic Login',
        'description' => 'Logowanie bez hasła dla RainLab.User — autoryzacja przez link wysyłany na e-mail.',
    ],
    'components' => [
        'magic_authentication' => [
            'name' => 'Magic Authentication',
            'description' => 'Formularz logowania bez hasła — wysyła link autoryzacyjny na e-mail użytkownika.',
        ],
        'magic_registration' => [
            'name' => 'Magic Registration',
            'description' => 'Formularz rejestracji bez hasła — tworzy konto i wysyła link autoryzacyjny.',
        ],
    ],
    'auth' => [
        'form_title' => 'Zaloguj się',
        'form_description' => 'Podaj swój adres e-mail, a wyślemy Ci link do logowania.',
        'email_label' => 'Adres e-mail',
        'send_link_button' => 'Wyślij link do logowania',
        'link_sent_title' => 'Sprawdź swoją skrzynkę e-mail',
        'link_sent_description' => 'Jeśli konto z tym adresem e-mail istnieje, wysłaliśmy link do logowania. Sprawdź swoją skrzynkę (również folder spam). Link wygasa za 15 minut.',
        'resend_link' => 'Wyślij ponownie',
        'new_user' => 'Nowy użytkownik?',
        'create_account' => 'Utwórz nowe konto',
    ],
    'registration' => [
        'title' => 'Utwórz konto',
        'description' => 'Podaj swoje dane. Wyślemy link do logowania na Twój e-mail.',
        'first_name' => 'Imię',
        'last_name' => 'Nazwisko',
        'email' => 'Adres e-mail',
        'submit' => 'Utwórz konto',
        'already_have_account' => 'Masz już konto?',
        'sign_in' => 'Zaloguj się',
        'disabled' => 'Rejestracja jest aktualnie wyłączona.',
    ],
    'errors' => [
        'token_invalid' => 'Ten link jest nieprawidłowy lub wygasł. Poproś o nowy.',
        'account_banned' => 'To konto zostało zawieszone.',
        'resend_cooldown' => 'Zbyt wiele prób. Poczekaj :minutes minut(y).',
        'email_taken' => 'Ten adres e-mail jest już zajęty.',
    ],
    'settings' => [
        'menu_label' => 'Magic Login',
        'menu_description' => 'Konfiguracja logowania bez hasła.',
        'tab_token' => 'Token',
        'tab_general' => 'Ogólne',
        'token_lifetime' => 'Czas życia tokena (minuty)',
        'token_lifetime_comment' => 'Jak długo link do logowania jest ważny po wysłaniu.',
        'free_resends' => 'Darmowe ponowienia',
        'free_resends_comment' => 'Ile razy użytkownik może poprosić o nowy link zanim włączy się blokada.',
        'resend_cooldown' => 'Czas blokady (minuty)',
        'resend_cooldown_comment' => 'Jak długo użytkownik musi czekać po wyczerpaniu darmowych ponowień.',
        'force_email_login' => 'Wymuś e-mail jako login',
        'force_email_login_comment' => 'Blokuje opcję zmiany atrybutu logowania w RainLab.User i wymusza e-mail.',
    ],
    'permissions' => [
        'manage_settings' => 'Zarządzaj ustawieniami Magic Login',
    ],
];
