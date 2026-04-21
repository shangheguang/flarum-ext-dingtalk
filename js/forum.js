import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import LogInButtons from 'flarum/forum/components/LogInButtons';
import Button from 'flarum/common/components/Button';

app.initializers.add('shangheguang-dingtalk', () => {
  extend(LogInButtons.prototype, 'items', function(items) {
    const appKey = app.forum.attribute('shangheguang-dingtalk.app_key');
    const enabled = app.forum.attribute('shangheguang-dingtalk.enabled');

    if (!enabled || !appKey) {
      return;
    }

    items.add(
      'dingtalk',
      Button.component(
        {
          className: 'Button LogInButton LogInButton--dingtalk',
          icon: 'fas fa-qrcode',
          onclick: () => {
            const redirectUri = app.forum.attribute('baseUrl') + '/dingtalk/auth';
            const authUrl = `https://login.dingtalk.com/oauth2/auth?appid=${appKey}&redirect_uri=${encodeURIComponent(redirectUri)}&response_type=code&scope=openid&prompt=consent`;
            window.location.href = authUrl;
          },
        },
        '钉钉登录'
      )
    );
  });
});
