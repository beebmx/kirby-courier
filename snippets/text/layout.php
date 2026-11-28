<?= Beebmx\KirbyCourier\Text::join(
    $slots->header(),
    \Kirby\Cms\App::instance()->kirbytext($slots->body()),
    $slots->subcopy(),
    $slots->footer(),
) ?>
