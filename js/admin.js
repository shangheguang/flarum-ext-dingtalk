import app from 'flarum/admin/app';

app.initializers.add('shangheguang-dingtalk', () => {
  app.extensionData
    .for('shangheguang-dingtalk')
    .registerSetting({
      setting: 'shangheguang-dingtalk.enabled',
      type: 'boolean',
      label: '启用钉钉登录',
    })
    .registerSetting({
      setting: 'shangheguang-dingtalk.app_key',
      type: 'text',
      label: 'AppKey',
    })
    .registerSetting({
      setting: 'shangheguang-dingtalk.app_secret',
      type: 'password',
      label: 'AppSecret',
    });
});
