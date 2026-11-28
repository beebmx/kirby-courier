<?php

use Beebmx\KirbyCourier\Image;
use Beebmx\KirbyCourier\Logo;
use Beebmx\KirbyCourier\Url;

it('keeps the absolute urls', function (string $url) {
    App(options: ['url' => '/', 'beebmx.courier.url' => 'https://mail.example.com']);

    expect(Url::absolute($url))->toBe($url);
})->with([
    'https://example.com/media/a.jpg',
    'http://example.com',
    '//cdn.example.com/a.jpg',
    'mailto:hi@example.com',
    'tel:+5255',
    'data:image/png;base64,AAAA',
    'cid:logo',
    '#top',
    '',
]);

it('uses the url of the current request', function () {
    App();

    expect(Url::absolute('/media/a.jpg'))->toBe('http://example.com/media/a.jpg')
        ->and(Url::base())->toBe('http://example.com');
});

it('keeps the relative urls without a base', function () {
    App(options: ['url' => '/']);

    expect(Url::base())->toBeNull()
        ->and(Url::absolute('/media/a.jpg'))->toBe('/media/a.jpg');
});

it('uses the courier url option as the base', function () {
    App(options: ['url' => '/', 'beebmx.courier.url' => 'https://mail.example.com/']);

    expect(Url::base())->toBe('https://mail.example.com')
        ->and(Url::absolute('/media/a.jpg'))->toBe('https://mail.example.com/media/a.jpg')
        ->and(Url::absolute('media/a.jpg'))->toBe('https://mail.example.com/media/a.jpg')
        ->and(Url::absolute('/'))->toBe('https://mail.example.com/');
});

it('prefers the courier url option over the url of the request', function () {
    App(options: ['beebmx.courier.url' => 'https://mail.example.com']);

    expect(Url::absolute('/media/a.jpg'))->toBe('https://mail.example.com/media/a.jpg')
        ->and(Url::absolute('http://example.com/media/a.jpg'))->toBe('http://example.com/media/a.jpg');
});

it('keeps the subfolder of the site once', function () {
    App(options: ['url' => '/shop', 'beebmx.courier.url' => 'https://example.com/shop']);

    expect(Url::absolute('/shop/media/a.jpg'))->toBe('https://example.com/shop/media/a.jpg')
        ->and(Url::absolute('/shop'))->toBe('https://example.com/shop/')
        ->and(Url::absolute('/shopping/a.jpg'))->toBe('https://example.com/shop/shopping/a.jpg');

    App(options: ['url' => '/', 'beebmx.courier.url' => 'https://example.com/shop']);

    expect(Url::absolute('/media/a.jpg'))->toBe('https://example.com/shop/media/a.jpg');
});

it('makes the urls of the images and the logo absolute', function () {
    App(
        roots: ['index' => dirname(fixtures('assets'))],
        options: ['url' => '/', 'beebmx.courier.url' => 'https://mail.example.com']
    );

    $home = site()->homePage();

    expect(Image::from($home->file('banner.jpg'))->url)->toStartWith('https://mail.example.com/media/pages/home/')
        ->and(Image::from($home->file('banner.jpg')->crop(600, 300))->url)->toStartWith('https://mail.example.com/media/pages/home/')
        ->and(Image::from(asset('assets/photo.jpg'))->url)->toBe('https://mail.example.com/assets/photo.jpg')
        ->and(Image::from($home->logo())->url)->toStartWith('https://mail.example.com/media/pages/home/')
        ->and(Image::from('/relative.png')->url)->toBe('/relative.png')
        ->and(Logo::url(fn () => $home->file('banner.jpg')))->toStartWith('https://mail.example.com/media/pages/home/')
        ->and(Logo::url(fn () => $home->logo()))->toStartWith('https://mail.example.com/media/pages/home/')
        ->and(Logo::url(fn () => asset('assets/photo.jpg')))->toBe('https://mail.example.com/assets/photo.jpg');
});
