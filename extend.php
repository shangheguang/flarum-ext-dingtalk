<?php

namespace Shangheguang\DingTalk;

use Flarum\Extend;
use Shangheguang\DingTalk\Controllers\DingTalkAuthController;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js'),

    new Extend\Locales(__DIR__.'/resources/locale'),

    (new Extend\Routes('forum'))
        ->get('/dingtalk/auth', 'dingtalk.auth', DingTalkAuthController::class),

    (new Extend\Settings())
        ->serializeToForum('shangheguang-dingtalk.app_key', 'shangheguang-dingtalk.app_key', 'strVal')
        ->serializeToForum('shangheguang-dingtalk.enabled', 'shangheguang-dingtalk.enabled', 'boolVal'),
];
