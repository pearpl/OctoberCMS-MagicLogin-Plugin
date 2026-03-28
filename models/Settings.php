<?php

namespace Pear\MagicLogin\Models;

use System\Models\SettingModel;

class Settings extends SettingModel
{
    public $settingsCode = 'pear_magiclogin_settings';

    public $settingsFields = 'fields.yaml';

    public function initSettingsData()
    {
        $this->token_lifetime = 15;
        $this->free_resends = 2;
        $this->resend_cooldown = 15;
        $this->force_email_login = true;
    }
}
