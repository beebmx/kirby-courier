<?php /* Renders an element of a notification (image, details or divider), its content is escaped as the lines */ ?>
<?php if (($element ?? null) instanceof Beebmx\KirbyCourier\Notification\Element && in_array($element->type, ['image', 'details', 'divider'], true)): ?>
<?php snippet('courier/'.$element->type, $element->data, slots: true) ?>
<?= Beebmx\KirbyCourier\Markdown::escape($element->slot) ?>
<?php endsnippet() ?>
<?php endif ?>
