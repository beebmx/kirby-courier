<?php snippet('courier/message', slots: true) ?>
<?php slot('body') ?>
# Your order

Visit [our site](https://example.com).
<?php snippet('courier/button', ['url' => 'https://example.com/order?a=1&b=2'], slots: true) ?>
View **order**
<?php endsnippet() ?>
<?php snippet('courier/panel', slots: true) ?>
A panel with a [link](https://example.com/panel).
<?php endsnippet() ?>
<?php snippet('courier/table', slots: true) ?>
| Item  | Price |
| ----- | ----: |
| Shirt | $20   |
| Hat   | $5    |
<?php endsnippet() ?>
<?php snippet('courier/code', slots: true) ?>
123 456
<?php endsnippet() ?>
Thanks
<?php endslot() ?>
<?php slot('subcopy') ?>
Copy [this link](https://example.com/copy).
<?php endslot() ?>
<?php endsnippet() ?>
