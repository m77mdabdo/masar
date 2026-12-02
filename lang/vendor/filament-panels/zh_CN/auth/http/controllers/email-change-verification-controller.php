<?php

return [
  'notifications' => [
    'unavailable' => [
      'title' => '该邮箱地址已不可用。',
      'body' => '在您的验证链接尚未使用期间，该邮箱地址已被另一个账户占用。',
    ],
    'verified' => [
      'title' => '邮箱地址已更改',
      'body' => '您的邮箱地址已成功更改为 :email。',
    ],
    'rejected' => [
      'title' => '无法更改电子邮件地址',
      'body' => '电子邮件更改未能完成。请重新尝试更改您的电子邮件地址。',
    ],
  ],
];
